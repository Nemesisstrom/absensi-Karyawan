<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\User;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    public function index()
    {
        // Gunakan paginate() bukan get() untuk mendapatkan objek Paginator
        $absensis = Absensi::with('user')
            ->whereDate('date', now(\App\Models\Setting::getTimezone())->toDateString())
            ->orderBy('check_in', 'asc')
            ->paginate(15); // 15 items per page
        $pendingLeaveRequests = Absensi::with('user')
            ->where('leave_status', 'pending')
            ->whereNotNull('leave_request_id')
            ->orderBy('leave_requested_at')
            ->get()
            ->groupBy('leave_request_id');

        return view('admin.absensis.index', compact('absensis', 'pendingLeaveRequests'));
    }

    public function decideLeaveRequest(Request $request, string $requestId, string $decision)
    {
        DB::transaction(function () use ($request, $requestId, $decision) {
            $leaveDays = Absensi::where('leave_request_id', $requestId)
                ->lockForUpdate()
                ->get();

            if ($leaveDays->isEmpty() || $leaveDays->contains(fn ($day) => $day->leave_status !== 'pending')) {
                abort(404, 'Pengajuan cuti tidak ditemukan atau sudah diputuskan.');
            }

            if ($decision === 'approve' && $leaveDays->contains(
                fn ($day) => $day->check_in
                    || $day->check_out
                    || in_array($day->status, ['hadir', 'terlambat'], true)
            )) {
                abort(422, 'Pengajuan tidak dapat disetujui karena terdapat absensi valid pada tanggal tersebut.');
            }

            foreach ($leaveDays as $day) {
                $day->leave_status = $decision === 'approve' ? 'approved' : 'rejected';
                $day->leave_decided_by = $request->user()->id;
                $day->leave_decided_at = now();
                if ($decision === 'approve') {
                    $day->status = $day->leave_type;
                    $day->keterangan = $day->leave_type === 'izin' ? $day->leave_reason : null;
                }
                $day->save();
            }
        });

        return back()->with('success', $decision === 'approve'
            ? 'Pengajuan berhasil disetujui.'
            : 'Pengajuan berhasil ditolak.');
    }

    public function raport(Request $request, AttendanceScheduleService $schedule)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'employee_id' => 'nullable|integer|exists:users,id',
        ]);
        $month = $validated['month'] ?? now(\App\Models\Setting::getTimezone())->format('Y-m');
        $startDate = Carbon::createFromFormat('!Y-m', $month, \App\Models\Setting::getTimezone())->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $employeesQuery = User::where('role', 'karyawan');
        if (!empty($validated['employee_id'])) {
            $employeesQuery->whereKey($validated['employee_id']);
        }
        $employees = $employeesQuery->get();

        $absensis = Absensi::with('user')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when(
                !empty($validated['employee_id']),
                fn ($query) => $query->where('user_id', $validated['employee_id'])
            )
            ->orderBy('date', 'desc')
            ->get()
            ->filter(fn (Absensi $absensi) => $schedule->isEligibleAlpha($absensi))
            ->values();
        
        $groupedAbsensis = $absensis->groupBy('user_id');
        
        return view('admin.absensis.raport', compact('employees', 'groupedAbsensis', 'absensis', 'month'));
    }

    // Method untuk absensi manual
    public function manualAttendance(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|in:hadir,alpha,izin,sakit',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $status = $request->status;
        if (in_array($status, ['hadir', 'terlambat'], true) && $request->filled('check_in')) {
            $status = Absensi::statusForCheckIn($request->check_in . ':00', User::findOrFail($request->user_id));
        }

        $absensi = Absensi::updateOrCreate(
            [
                'user_id' => $request->user_id,
                'date' => $request->date
            ],
            [
                'status' => $status,
                'check_in' => $request->check_in ? $request->check_in . ':00' : null,
                'check_out' => $request->check_out ? $request->check_out . ':00' : null,
                'keterangan' => $request->keterangan,
            ]
        );

        return redirect()->back()->with('success', 'Absensi manual berhasil disimpan.');
    }
}