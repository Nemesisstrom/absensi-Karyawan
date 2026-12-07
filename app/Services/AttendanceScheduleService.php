<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;

class AttendanceScheduleService
{
    private array $employeeScheduleCache = [];
    private array $settingCache = [];

    private function settingValue(string $key, $default = null)
    {
        if (!array_key_exists($key, $this->settingCache)) {
            $this->settingCache[$key] = Setting::getValue($key, $default);
        }

        return $this->settingCache[$key];
    }

    private function timezone(): string
    {
        return $this->settingValue('timezone', 'Asia/Jakarta');
    }

    private function employeeSchedule(User $user): ?Employee
    {
        if (!array_key_exists($user->id, $this->employeeScheduleCache)) {
            $this->employeeScheduleCache[$user->id] = Employee::where('email', $user->email)->first();
        }

        return $this->employeeScheduleCache[$user->id];
    }

    public function isScheduledWorkday(string $date, ?User $user = null): bool
    {
        $day = Carbon::parse($date, $this->timezone())->dayOfWeekIso;
        $employeeSchedule = $user ? $this->employeeSchedule($user) : null;
        if ($employeeSchedule?->work_schedule_mode === 'none') {
            return false;
        }
        $workDays = $employeeSchedule?->work_schedule_mode === 'custom'
            ? array_map('intval', array_filter(explode(',', (string) $employeeSchedule->work_days), 'strlen'))
            : array_map('intval', explode(',', $this->settingValue('work_days', '1,2,3,4,5')));
        $holidays = preg_split('/[\r\n,]+/', (string) $this->settingValue('holiday_dates', ''));

        return in_array($day, $workDays, true)
            && !in_array($date, array_map('trim', $holidays), true);
    }

    public function hasApprovedLeave(int $userId, string $date): bool
    {
        return Absensi::where('user_id', $userId)
            ->whereDate('date', $date)
            ->where('leave_status', 'approved')
            ->exists();
    }

    public function isEligibleAlpha(Absensi $attendance): bool
    {
        if ($attendance->status !== 'alpha') {
            return true;
        }

        return $attendance->leave_status !== 'approved'
            && $this->isScheduledWorkday(
                Carbon::parse($attendance->date)->toDateString(),
                $attendance->user
            );
    }

    public function getWorkStartTime(?User $user = null): string
    {
        $employee = $user ? $this->employeeSchedule($user) : null;

        return $employee?->work_schedule_mode === 'custom' && $employee->work_start_time
            ? $employee->work_start_time
            : $this->settingValue('work_start_time', '08:00:00');
    }

    public function getWorkEndTime(?User $user = null): string
    {
        $employee = $user ? $this->employeeSchedule($user) : null;

        return $employee?->work_schedule_mode === 'custom' && $employee->work_end_time
            ? $employee->work_end_time
            : $this->settingValue('work_end_time', '17:00:00');
    }

    public function canCheckInAt(?Carbon $time = null, ?User $user = null): bool
    {
        $timezone = $this->timezone();
        $time = ($time ?? Carbon::now($timezone))->copy()->timezone($timezone);
        $start = Carbon::parse($time->toDateString() . ' ' . $this->getWorkStartTime($user), $timezone);
        $checkInDeadline = Carbon::parse(
            $time->toDateString() . ' ' . $this->getWorkEndTime($user),
            $timezone
        )->addMinutes(30);

        return $time->greaterThanOrEqualTo($start)
            && $time->lessThanOrEqualTo($checkInDeadline);
    }

    public function checkInUnavailableReason(?Carbon $time = null, ?User $user = null): string
    {
        $timezone = $this->timezone();
        $time = ($time ?? Carbon::now($timezone))->copy()->timezone($timezone);

        if ($this->isPastCheckoutDeadline($time, $user)) {
            $deadline = Carbon::parse(
                $time->toDateString() . ' ' . $this->getWorkEndTime($user),
                $timezone
            )->addMinutes(30);

            return 'Batas waktu absen masuk sudah terlewati pada pukul ' . $deadline->format('H:i') . '.';
        }

        return 'Absen masuk hanya dapat dilakukan mulai pukul '
            . substr($this->getWorkStartTime($user), 0, 5) . '.';
    }

    public function canCheckOutAt(?Carbon $time = null, ?User $user = null): bool
    {
        $timezone = $this->timezone();
        $time = ($time ?? Carbon::now($timezone))->copy()->timezone($timezone);
        $end = Carbon::parse($time->toDateString() . ' ' . $this->getWorkEndTime($user), $timezone);

        return $time->greaterThanOrEqualTo($end)
            && $time->lessThanOrEqualTo($end->copy()->addMinutes(30));
    }

    public function isPastCheckoutDeadline(?Carbon $time = null, ?User $user = null): bool
    {
        $timezone = $this->timezone();
        $time = ($time ?? Carbon::now($timezone))->copy()->timezone($timezone);
        $end = Carbon::parse($time->toDateString() . ' ' . $this->getWorkEndTime($user), $timezone);

        return $time->greaterThan($end->addMinutes(30));
    }
}
