<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(AttendanceScheduleService $schedule)
    {
        $today = Carbon::today(Setting::getTimezone());
        $startDate = $today->copy()->subDays(6);
        $totalKaryawan = Employee::where('role', 'karyawan')->count();
        $dailyAttendance = Absensi::query()
            ->with('user')
            ->whereBetween('date', [$startDate->toDateString(), $today->toDateString()])
            ->orderBy('status')
            ->orderBy('user_id')
            ->get()
            ->filter(fn (Absensi $absensi) => $schedule->isEligibleAlpha($absensi))
            ->groupBy(fn ($record) => Carbon::parse($record->date)->toDateString());
        $absensiHariIni = $dailyAttendance->get($today->toDateString(), collect())->values();
        $hadirHariIni = $absensiHariIni->whereIn('status', ['hadir', 'terlambat'])->count();
        $tidakHadir = $absensiHariIni->where('status', 'alpha')->count();

        $dailyStatistics = collect(range(0, 6))->map(function ($daysAgo) use ($today, $dailyAttendance) {
            $date = $today->copy()->subDays(6 - $daysAgo);
            $statusCounts = [
                'hadir' => 0,
                'terlambat' => 0,
                'alpha' => 0,
                'izin' => 0,
                'sakit' => 0,
            ];

            foreach ($dailyAttendance->get($date->toDateString(), collect()) as $record) {
                if (array_key_exists($record->status, $statusCounts)) {
                    $statusCounts[$record->status]++;
                }
            }

            return [
                'label' => $date->isoFormat('ddd D/M'),
                ...$statusCounts,
            ];
        });

        return view('admin.dashboard', compact(
            'totalKaryawan',
            'hadirHariIni',
            'tidakHadir',
            'dailyStatistics',
            'absensiHariIni'
        ));
    }
}
