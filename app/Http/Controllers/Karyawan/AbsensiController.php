<?php

namespace App\Http\Controllers\Karyawan;

use App\Models\User;
use App\Models\Setting;
use App\Services\AttendanceLocationService;
use App\Services\AttendanceScheduleService;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonPeriod;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AbsensiController extends Controller
{
    public function index()
    {
        $absensis = Auth::user()->absensis()
            ->orderBy('date', 'desc')
            ->paginate(10);
        return view('karyawan.absensi.index', compact('absensis'));
    }

    public function qrCode()
    {
        $user = Auth::user();
        $today = now(Setting::getTimezone())->toDateString();

        // Generate QR Code data
        $qrData = [
            'user_id' => $user->id,
            'date' => $today,
            'timestamp' => now(Setting::getTimezone())->timestamp,
            'device_fingerprint' => $user->device_fingerprint,
            'token' => md5($user->id . $today . now()->timestamp . env('APP_KEY'))
        ];

        $qrCodeData = json_encode($qrData);
        $qrCode = QrCode::size(300)->generate($qrCodeData);

        // Cek status absensi hari ini
        $todayAbsensi = Absensi::where('user_id', $user->id)->whereDate('date', $today)->first();

        $locationRestricted = app(AttendanceLocationService::class)->isRestricted();
        $todayAbsensi ??= new Absensi();

        return view('karyawan.absensi.qr-code', compact('qrCode', 'qrCodeData', 'todayAbsensi', 'locationRestricted'));
    }

    public function store(Request $request, AttendanceLocationService $locationService, AttendanceScheduleService $schedule)
    {
        $coordinateRules = $locationService->isRestricted()
            ? ['required', 'numeric']
            : ['nullable', 'numeric'];
        $request->validate([
            'type' => 'required|in:in,out',
            'location' => 'nullable|string',
            'latitude' => [...$coordinateRules, 'between:-90,90'],
            'longitude' => [...$coordinateRules, 'between:-180,180'],
        ]);

        $now = now(Setting::getTimezone());
        $today = $now->toDateString();
        $user = Auth::user();

        if (!$schedule->isScheduledWorkday($today, auth()->user())) {
            return back()->with('error', 'Absensi tidak tersedia pada hari libur atau hari nonkerja.');
        }

        if ($schedule->hasApprovedLeave($user->id, $today)) {
            return back()->with('error', 'Absensi tidak dapat dilakukan pada tanggal cuti yang telah disetujui.');
        }

        if (!$locationService->allowsAttendance(
            $request->filled('latitude') ? (float) $request->latitude : null,
            $request->filled('longitude') ? (float) $request->longitude : null
        )) {
            return back()->with('error', 'Lokasi absensi harus berada dalam radius kantor (' . Setting::getToleranceRadius() . ' meter).');
        }

        $absensi = Absensi::firstOrNew(['user_id' => $user->id, 'date' => $today]);

        if ($request->type == 'in') {
            if (!$schedule->canCheckInAt($now, auth()->user())) {
                return back()->with('error', $schedule->checkInUnavailableReason($now, $user));
            }
            if ($absensi->check_in) {
                return back()->with('error', 'Absen masuk hari ini sudah tercatat.');
            }

            $checkInTime = $now->format('H:i:s');
            $absensi->check_in = $checkInTime;
            $absensi->location_in = $request->filled('latitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : null;
            $absensi->status = Absensi::statusForCheckIn($checkInTime, auth()->user());
            $absensi->save();

            return back()->with('success', 'Absen masuk berhasil dicatat.');
        } else {
            if (!$schedule->canCheckOutAt($now, auth()->user())) {
                return back()->with('error', 'Absen pulang hanya dapat dilakukan pukul ' . substr($schedule->getWorkEndTime($user), 0, 5) . ' sampai 30 menit sesudahnya.');
            }
            // Validasi apakah sudah absen masuk
            if (!$absensi->check_in) {
                return back()->with('error', 'Anda harus absen masuk terlebih dahulu.');
            }
            if ($absensi->check_out) {
                return back()->with('error', 'Absen pulang hari ini sudah tercatat.');
            }

            $absensi->check_out = $now->format('H:i:s');
            $absensi->location_out = $request->filled('latitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : $request->input('location');
            $absensi->save();

            return back()->with('success', 'Absen pulang berhasil dicatat.');
        }
    }

    public function submitLeaveRequest(Request $request, AttendanceScheduleService $schedule)
    {
        $validated = $request->validate([
            'type' => 'required|in:izin,sakit,cuti',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required_if:type,izin|nullable|string|max:255',
        ]);

        $startDate = \Carbon\Carbon::parse($validated['start_date'], Setting::getTimezone())->toDateString();
        $endDate = \Carbon\Carbon::parse($validated['end_date'], Setting::getTimezone())->toDateString();
        if ($startDate < now(Setting::getTimezone())->toDateString()) {
            return back()->withErrors([
                'start_date' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            ])->withInput();
        }

        $dates = CarbonPeriod::create($startDate, $endDate);
        $conflict = Auth::user()->absensis()
            ->whereBetween('date', [$startDate, $endDate])
            ->where(function ($query) {
                $query->where(function ($existing) {
                    $existing->where('status', '!=', 'alpha')
                        ->orWhereNotNull('leave_request_id');
                })
                ->orWhereNotNull('check_in')
                ->orWhereNotNull('check_out');
            })
            ->exists();

        if ($conflict) {
            return back()->withErrors([
                'start_date' => 'Rentang tanggal mencakup absensi yang sudah tercatat.',
            ])->withInput();
        }

        $requestId = (string) \Illuminate\Support\Str::uuid();
        $workDates = collect($dates)->filter(
            fn ($date) => $schedule->isScheduledWorkday($date->toDateString(), auth()->user())
        )->values();

        if ($workDates->isEmpty()) {
            return back()->withErrors([
                'start_date' => 'Rentang tanggal tidak mencakup hari kerja terjadwal.',
            ])->withInput();
        }

        DB::transaction(function () use ($workDates, $validated, $requestId) {
            foreach ($workDates as $date) {
                Absensi::updateOrCreate(
                    ['user_id' => Auth::id(), 'date' => $date->toDateString()],
                    [
                        'status' => 'pending',
                        'leave_type' => $validated['type'],
                        'leave_status' => 'pending',
                        'leave_reason' => $validated['type'] === 'izin' ? $validated['reason'] : null,
                        'keterangan' => $validated['type'] === 'izin' ? $validated['reason'] : null,
                        'leave_request_id' => $requestId,
                        'leave_requested_at' => now(Setting::getTimezone()),
                    ]
                );
            }
        });

        return back()->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function scanQRCode(Request $request, AttendanceLocationService $locationService, AttendanceScheduleService $schedule)
    {
        $coordinateRules = $locationService->isRestricted()
            ? ['required', 'numeric']
            : ['nullable', 'numeric'];
        $request->validate([
            'qr_data' => 'required|string',
            'latitude' => [...$coordinateRules, 'between:-90,90'],
            'longitude' => [...$coordinateRules, 'between:-180,180'],
        ]);

        try {
            $qrData = json_decode($request->qr_data, true);

            if (!$qrData || !isset($qrData['user_id']) || !isset($qrData['date'])) {
                return response()->json(['error' => 'QR Code tidak valid'], 400);
            }

            // Validasi user
            if ($qrData['user_id'] != Auth::id()) {
                return response()->json(['error' => 'QR Code tidak valid untuk user ini'], 400);
            }

            // Validasi tanggal
            if ($qrData['date'] != now(Setting::getTimezone())->toDateString()) {
                return response()->json(['error' => 'QR Code sudah kadaluarsa'], 400);
            }

            // Validasi device fingerprint
            $user = Auth::user();
            if (isset($qrData['device_fingerprint']) && $qrData['device_fingerprint'] !== $user->device_fingerprint) {
                return response()->json(['error' => 'QR Code tidak dapat digunakan di device ini'], 400);
            }

            // Validasi token (5 menit expired)
            $qrTime = $qrData['timestamp'];
            $currentTime = now()->timestamp;

            if (($currentTime - $qrTime) > 300) { // 5 menit
                return response()->json(['error' => 'QR Code sudah kadaluarsa'], 400);
            }

            // Cek status absensi hari ini
            $today = now(Setting::getTimezone())->toDateString();
            $absensi = Absensi::where('user_id', Auth::id())->where('date', $today)->first();
            $now = now(Setting::getTimezone());

            if (!$schedule->isScheduledWorkday($today, auth()->user())) {
                return response()->json(['error' => 'Absensi tidak tersedia pada hari libur atau hari nonkerja'], 403);
            }
            if ($schedule->hasApprovedLeave(Auth::id(), $today)) {
                return response()->json(['error' => 'Absensi tidak dapat dilakukan pada tanggal cuti yang telah disetujui'], 403);
            }

            // Tentukan apakah absen masuk atau pulang
            if (!$absensi || !$absensi->check_in) {
                if (!$schedule->canCheckInAt($now, auth()->user())) {
                    return response()->json(['error' => $schedule->checkInUnavailableReason($now, $user)], 403);
                }

                if (!$locationService->allowsAttendance(
                    $request->filled('latitude') ? (float) $request->latitude : null,
                    $request->filled('longitude') ? (float) $request->longitude : null
                )) {
                    return response()->json([
                        'error' => 'Absen masuk hanya dapat dilakukan dalam radius kantor (' . Setting::getToleranceRadius() . ' meter).',
                    ], 403);
                }

                $absensi = $absensi ?: Absensi::firstOrCreate(
                    ['user_id' => Auth::id(), 'date' => $today],
                    ['status' => 'alpha']
                );
                if ($absensi->check_in) {
                    return response()->json(['error' => 'Absen masuk hari ini sudah tercatat'], 409);
                }
                // Absen masuk
                $checkInTime = now(Setting::getTimezone())->format('H:i:s');
                $absensi->update([
                    'check_in' => $checkInTime,
                    'location_in' => $request->filled('latitude') && $request->filled('longitude')
                        ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                        : null,
                    'status' => Absensi::statusForCheckIn($checkInTime, auth()->user())
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Absen masuk berhasil!',
                    'type' => 'check_in'
                ]);
            } elseif (!$absensi->check_out) {
                if (!$schedule->canCheckOutAt($now, auth()->user())) {
                    return response()->json([
                        'error' => 'Absen pulang hanya dapat dilakukan pukul ' . substr($schedule->getWorkEndTime($user), 0, 5) . ' sampai 30 menit sesudahnya.',
                    ], 403);
                }
                if (!$locationService->allowsAttendance(
                    $request->filled('latitude') ? (float) $request->latitude : null,
                    $request->filled('longitude') ? (float) $request->longitude : null
                )) {
                    return response()->json([
                        'error' => 'Lokasi absensi harus berada dalam radius kantor (' . Setting::getToleranceRadius() . ' meter).',
                    ], 403);
                }
                if ($absensi->check_out) {
                    return response()->json(['error' => 'Absen pulang hari ini sudah tercatat'], 409);
                }

                // Absen pulang
                $absensi->update([
                    'check_out' => $now->format('H:i:s'),
                    'location_out' => $request->filled('latitude') && $request->filled('longitude')
                        ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                        : null,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Absen pulang berhasil!',
                    'type' => 'check_out'
                ]);
            } else {
                return response()->json(['error' => 'Anda sudah absen hari ini'], 400);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'Terjadi kesalahan saat memproses QR Code'], 500);
        }
    }

    public function fingerprint(AttendanceScheduleService $schedule)
    {
        $user = Auth::user();
        $today = now(Setting::getTimezone())->toDateString();

        // Cek status absensi hari ini
        $todayAbsensi = Absensi::where('user_id', $user->id)->whereDate('date', $today)->first() ?: new Absensi();

        $scheduledToday = $schedule->isScheduledWorkday($today, $user);
        $hasApprovedLeave = $schedule->hasApprovedLeave($user->id, $today);
        $canCheckIn = $scheduledToday
            && !$hasApprovedLeave
            && $schedule->canCheckInAt(user: $user);
        $canCheckOut = $scheduledToday
            && !$hasApprovedLeave
            && $schedule->canCheckOutAt(user: $user);
        $checkInUnavailableReason = !$scheduledToday
            ? 'Hari ini bukan jadwal kerja Anda.'
            : ($hasApprovedLeave
                ? 'Cuti Anda telah disetujui untuk hari ini.'
                : $schedule->checkInUnavailableReason(user: $user));
        $workEndTime = $schedule->getWorkEndTime($user);
        $checkOutUnavailableReason = !$scheduledToday || $hasApprovedLeave
            ? 'Absensi tidak tersedia pada tanggal ini.'
            : (now(Setting::getTimezone())->lessThan(
                \Carbon\Carbon::parse($today . ' ' . $workEndTime, Setting::getTimezone())
            )
                ? 'Absen pulang tersedia mulai pukul ' . substr($workEndTime, 0, 5) . '.'
                : 'Batas waktu absen pulang sudah terlewati.');

        $locationRestricted = app(AttendanceLocationService::class)->isRestricted();

        return view('karyawan.absensi.fingerprint', compact(
            'todayAbsensi',
            'canCheckIn',
            'canCheckOut',
            'checkInUnavailableReason',
            'checkOutUnavailableReason',
            'workEndTime',
            'locationRestricted'
        ));
    }

    public function storeFingerprint(Request $request, AttendanceLocationService $locationService, AttendanceScheduleService $schedule)
    {
        $coordinateRules = $locationService->isRestricted()
            ? ['required', 'numeric']
            : ['nullable', 'numeric'];
        $request->validate([
            'type' => 'required|in:in,out',
            'fingerprint_data' => 'required|string',
            'latitude' => [...$coordinateRules, 'between:-90,90'],
            'longitude' => [...$coordinateRules, 'between:-180,180'],
        ]);

        $now = now(Setting::getTimezone());
        $today = $now->toDateString();
        $user = Auth::user();

        if (!$schedule->isScheduledWorkday($today, auth()->user())) {
            return response()->json(['error' => 'Absensi tidak tersedia pada hari libur atau hari nonkerja'], 403);
        }
        if ($schedule->hasApprovedLeave($user->id, $today)) {
            return response()->json(['error' => 'Absensi tidak dapat dilakukan pada tanggal cuti yang telah disetujui'], 403);
        }
        if (!$locationService->allowsAttendance(
            $request->filled('latitude') ? (float) $request->latitude : null,
            $request->filled('longitude') ? (float) $request->longitude : null
        )) {
            return response()->json([
                'error' => 'Lokasi absensi harus berada dalam radius kantor (' . Setting::getToleranceRadius() . ' meter).',
            ], 403);
        }

        // Validasi fingerprint data (simulasi - di production bisa pakai library fingerprint)
        if (!$this->validateFingerprint($request->fingerprint_data, $user)) {
            return response()->json(['error' => 'Fingerprint tidak valid'], 400);
        }

        $absensi = Absensi::firstOrNew(['user_id' => $user->id, 'date' => $today]);

        if ($request->type == 'in') {
            if (!$schedule->canCheckInAt($now, auth()->user())) {
                return response()->json(['error' => $schedule->checkInUnavailableReason($now, $user)], 403);
            }
            if ($absensi->check_in) {
                return response()->json(['error' => 'Absen masuk hari ini sudah tercatat'], 409);
            }

            $checkInTime = $now->format('H:i:s');
            $absensi->check_in = $checkInTime;
            $absensi->location_in = $request->filled('latitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : null;
            $absensi->status = Absensi::statusForCheckIn($checkInTime, auth()->user());
            $absensi->save();

            return response()->json([
                'success' => true,
                'message' => 'Absen masuk berhasil!',
                'type' => 'check_in',
                'time' => $checkInTime
            ]);
        } else {
            // Validasi apakah sudah absen masuk
            if (!$absensi->check_in) {
                return response()->json(['error' => 'Anda harus absen masuk terlebih dahulu'], 400);
            }

            if (!$schedule->canCheckOutAt($now, auth()->user())) {
                return response()->json([
                    'error' => 'Absen pulang hanya dapat dilakukan pukul ' . substr($schedule->getWorkEndTime($user), 0, 5) . ' sampai 30 menit sesudahnya.',
                ], 403);
            }
            if ($absensi->check_out) {
                return response()->json(['error' => 'Absen pulang hari ini sudah tercatat'], 409);
            }

            $checkOutTime = $now->format('H:i:s');
            $absensi->check_out = $checkOutTime;
            $absensi->location_out = $request->filled('latitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : null;
            $absensi->save();

            return response()->json([
                'success' => true,
                'message' => 'Absen pulang berhasil!',
                'type' => 'check_out',
                'time' => $checkOutTime
            ]);
        }
    }

    // Method simulasi validasi fingerprint
    private function validateFingerprint($fingerprintData, $user)
    {
        // Di production, di sini akan ada validasi fingerprint yang sebenarnya
        // Untuk demo, kita akan menerima semua fingerprint
        // Tapi tetap memeriksa device fingerprint yang sudah ada

        if ($user->device_fingerprint) {
            $deviceFingerprint = $this->generateDeviceFingerprint(request());
            return $user->device_fingerprint === $deviceFingerprint;
        }

        return true;
    }

    private function generateDeviceFingerprint(Request $request)
    {
        $userAgent = $request->userAgent();
        $ipAddress = $request->ip();
        $acceptLanguage = $request->header('Accept-Language');

        $deviceInfo = $userAgent . $ipAddress . $acceptLanguage;
        return hash('sha256', $deviceInfo);
    }

}
