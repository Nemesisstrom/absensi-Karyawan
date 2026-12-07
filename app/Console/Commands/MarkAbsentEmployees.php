<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\Employee;
use App\Models\User;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkAbsentEmployees extends Command
{
    protected $signature = 'absensi:mark-absent';
    protected $description = 'Mark absent employees after the scheduled checkout window';

    public function handle(AttendanceScheduleService $schedule): int
    {
        $now = Carbon::now(\App\Models\Setting::getTimezone());
        $date = $now->toDateString();

        $inactiveEmployeeEmails = Employee::where('status', 'inactive')->select('email');
        $employees = User::where('role', 'karyawan')
            ->where('is_active', true)
            ->whereNotIn('email', $inactiveEmployeeEmails)
            ->get();

        foreach ($employees as $employee) {
            if (!$schedule->isScheduledWorkday($date, $employee)
                || !$schedule->isPastCheckoutDeadline($now, $employee)) {
                continue;
            }

            if ($schedule->hasApprovedLeave($employee->id, $date)) {
                continue;
            }

            $attendance = Absensi::where('user_id', $employee->id)
                ->whereDate('date', $date)
                ->first();

            if ($attendance && (
                $attendance->check_in
                || $attendance->check_out
                || in_array($attendance->status, ['hadir', 'terlambat'], true)
            )) {
                continue;
            }

            if ($attendance) {
                $attendance->status = 'alpha';
                $attendance->save();
            } elseif (!$attendance) {
                Absensi::firstOrCreate(
                    ['user_id' => $employee->id, 'date' => $date],
                    ['status' => 'alpha']
                );
            }
        }

        $this->info('Alpha records processed successfully.');
        return self::SUCCESS;
    }
}
