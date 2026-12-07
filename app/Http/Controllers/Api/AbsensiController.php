<?php

namespace App\Http\Controllers\Api;

use App\Notifications\AbsensiNotification;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Setting;
use App\Services\AttendanceLocationService;
use App\Services\QRCodeService;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbsensiController extends Controller
{
    protected $qrService;

    public function __construct(QRCodeService $qrService)
    {
        $this->qrService = $qrService;
    }

    public function checkIn(Request $request, AttendanceLocationService $locationService, AttendanceScheduleService $schedule)
    {
        $coordinateRules = $locationService->isRestricted()
            ? ['required', 'numeric']
            : ['nullable', 'numeric'];
        $request->validate([
            'qr_code' => 'required',
            'location' => 'nullable|string',
            'latitude' => [...$coordinateRules, 'between:-90,90'],
            'longitude' => [...$coordinateRules, 'between:-180,180'],
        ]);

        // Validasi QR Code
        $qrData = $this->qrService->validateAttendanceQR($request->qr_code, Auth::id());
        if (!$qrData) {
            return response()->json(['error' => 'Invalid QR Code'], 400);
        }

        $now = now(Setting::getTimezone());
        if ($qrData['date'] !== $now->toDateString()) {
            return response()->json(['error' => 'QR Code is not valid for today'], 403);
        }
        if (!$schedule->isScheduledWorkday($now->toDateString(), Auth::user()) || $schedule->hasApprovedLeave(Auth::id(), $now->toDateString())) {
            return response()->json(['error' => 'Absensi tidak tersedia pada tanggal ini'], 403);
        }
        if (!$schedule->canCheckInAt($now, Auth::user())) {
            return response()->json([
                'error' => $schedule->checkInUnavailableReason($now, Auth::user()),
            ], 403);
        }
        if (!$locationService->allowsAttendance(
            $request->filled('latitude') ? (float) $request->latitude : null,
            $request->filled('longitude') ? (float) $request->longitude : null
        )) {
            return response()->json([
                'error' => 'Check-in is only allowed within ' . Setting::getToleranceRadius() . ' meters of the office.',
            ], 403);
        }

        $checkInTime = $now->toTimeString();
        $attendance = Absensi::firstOrNew([
            'user_id' => Auth::id(),
            'date' => $qrData['date'],
        ]);

        if ($attendance->check_in) {
            return response()->json(['error' => 'You have already checked in'], 409);
        }
        $attendance->fill([
            'check_in' => $checkInTime,
            'location_in' => $request->filled('latitude') && $request->filled('longitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : null,
            'status' => Absensi::statusForCheckIn($checkInTime, Auth::user()),
        ])->save();

        // Cek keterlambatan
        $workStartTime = Carbon::parse(
            $schedule->getWorkStartTime(Auth::user()),
            Setting::getTimezone()
        );
        if (Carbon::parse($checkInTime, Setting::getTimezone())->greaterThan($workStartTime->copy()->addMinutes(30))) {
            // Hitung keterlambatan dalam menit
            $lateMinutes = (strtotime($checkInTime) - strtotime($workStartTime)) / 60;

            // Kirim notifikasi keterlambatan
            $admins = \App\Models\User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\AbsensiNotification([
                    'type' => 'late',
                    'employee_name' => Auth::user()->name,
                    'time' => $checkInTime,
                    'late_minutes' => round($lateMinutes)
                ]));
            }
        }

        return response()->json([
            'message' => 'Check-in successful',
            'absensi' => $attendance
        ]);
    }

    public function checkOut(Request $request, AttendanceLocationService $locationService, AttendanceScheduleService $schedule)
    {
        $coordinateRules = $locationService->isRestricted()
            ? ['required', 'numeric']
            : ['nullable', 'numeric'];
        $request->validate([
            'qr_code' => 'required',
            'location' => 'nullable|string',
            'latitude' => [...$coordinateRules, 'between:-90,90'],
            'longitude' => [...$coordinateRules, 'between:-180,180'],
        ]);

        // Validasi QR Code
        $qrData = $this->qrService->validateAttendanceQR($request->qr_code, Auth::id());
        if (!$qrData) {
            return response()->json(['error' => 'Invalid QR Code'], 400);
        }

        $now = now(Setting::getTimezone());
        if ($qrData['date'] !== $now->toDateString()
            || !$schedule->isScheduledWorkday($now->toDateString(), Auth::user())
            || $schedule->hasApprovedLeave(Auth::id(), $now->toDateString())) {
            return response()->json(['error' => 'Absensi tidak tersedia pada tanggal ini'], 403);
        }

        $absensi = Absensi::where('user_id', Auth::id())
            ->whereDate('date', $qrData['date'])
            ->first();

        if (!$absensi || !$absensi->check_in) {
            return response()->json(['error' => 'You must check in first'], 400);
        }

        if (!$schedule->canCheckOutAt($now, Auth::user())) {
            return response()->json([
                'error' => 'Absen pulang hanya dapat dilakukan mulai pukul ' . substr($schedule->getWorkEndTime(Auth::user()), 0, 5) . '.',
            ], 403);
        }
        if (!$locationService->allowsAttendance(
            $request->filled('latitude') ? (float) $request->latitude : null,
            $request->filled('longitude') ? (float) $request->longitude : null
        )) {
            return response()->json(['error' => 'Lokasi absensi harus berada dalam radius kantor'], 403);
        }
        if ($absensi->check_out) {
            return response()->json(['error' => 'You have already checked out'], 409);
        }

        $absensi->update([
            'check_out' => $now->toTimeString(),
            'location_out' => $request->filled('latitude') && $request->filled('longitude')
                ? $locationService->formatCoordinates((float) $request->latitude, (float) $request->longitude)
                : $request->input('location'),
        ]);

        return response()->json([
            'message' => 'Check-out successful',
            'absensi' => $absensi
        ]);
    }

    public function history(Request $request)
    {
        $attendances = Auth::user()->absensis()
            ->orderBy('date', 'desc')
            ->paginate(20);

        return response()->json($attendances);
    }
}
