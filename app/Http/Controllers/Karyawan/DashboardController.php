<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(AttendanceScheduleService $schedule)
    {
        // ✅ Ambil karyawan yang sedang login
        $employee = Auth::user(); // Bukan Employee::find(1)

        // ✅ Pastikan user yang login adalah karyawan
        if (!$employee || $employee->role !== 'karyawan') {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'Akses ditolak.']);
        }

        $timezone = Setting::getTimezone();
        $today = now($timezone)->toDateString();
        $monthStart = Carbon::parse($today, $timezone)->startOfMonth()->toDateString();
        $monthlyStatistics = $employee->absensis()
            ->whereBetween('date', [$monthStart, $today])
            ->selectRaw("
                SUM(CASE WHEN status IN ('hadir', 'terlambat') THEN 1 ELSE 0 END) as total_hadir,
                SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as total_terlambat,
                SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as total_alpha
            ")
            ->first();
        $totalHadir = (int) $monthlyStatistics->total_hadir;
        $totalTerlambat = (int) $monthlyStatistics->total_terlambat;
        $totalAlpha = (int) $monthlyStatistics->total_alpha;
        $todayAbsensi = $employee->absensis()->where('date', $today)->first();
        $scheduledToday = $schedule->isScheduledWorkday($today, $employee);
        $hasApprovedLeave = $schedule->hasApprovedLeave($employee->id, $today);
        $canCheckOut = $scheduledToday
            && !$hasApprovedLeave
            && $schedule->canCheckOutAt(user: $employee);
        $canCheckIn = $scheduledToday
            && !$hasApprovedLeave
            && $schedule->canCheckInAt(user: $employee);
        $workStartTime = $schedule->getWorkStartTime($employee);
        $workEndTime = $schedule->getWorkEndTime($employee);
        $checkInUnavailableReason = !$scheduledToday
            ? 'Hari ini bukan jadwal kerja Anda.'
            : ($hasApprovedLeave
                ? 'Cuti Anda telah disetujui untuk hari ini.'
                : $schedule->checkInUnavailableReason(user: $employee));
        $checkOutUnavailableReason = !$scheduledToday || $hasApprovedLeave
            ? 'Absensi tidak tersedia pada tanggal ini.'
            : (now($timezone)->lessThan(
                Carbon::parse($today . ' ' . $workEndTime, $timezone)
            )
                ? 'Absen pulang tersedia mulai pukul ' . substr($workEndTime, 0, 5) . '.'
                : 'Batas waktu absen pulang sudah terlewati.');
        $locationRestricted = Setting::getValue('attendance_location_mode', 'restricted') === 'restricted';

        return view('karyawan.dashboard', compact(
            'employee',
            'todayAbsensi',
            'totalHadir',
            'totalTerlambat',
            'totalAlpha',
            'canCheckOut',
            'canCheckIn',
            'workStartTime',
            'workEndTime',
            'checkInUnavailableReason',
            'checkOutUnavailableReason',
            'locationRestricted'
        ));
    }
}
