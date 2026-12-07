<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'check_in',
        'check_out',
        'status', // hadir, alpha, izin, sakit
        'location_in',
        'location_out',
        'keterangan', // untuk izin/sakit
        'leave_type',
        'leave_status',
        'leave_reason',
        'leave_request_id',
        'leave_requested_at',
        'leave_decided_by',
        'leave_decided_at',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime:H:i:s',
        'check_out' => 'datetime:H:i:s',
        'leave_requested_at' => 'datetime',
        'leave_decided_at' => 'datetime',
    ];

    protected $table = 'absensis';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accessor untuk mendapatkan jam kerja
    public function getWorkingHoursAttribute()
    {
        if ($this->check_in && $this->check_out && in_array($this->status, ['hadir', 'terlambat'], true)) {
            $in = \Carbon\Carbon::parse($this->check_in);
            $out = \Carbon\Carbon::parse($this->check_out);

            if ($out->lessThan($in)) {
                $out->addDay();
            }

            return round($in->diffInMinutes($out) / 60, 2);
        }

        return 0;
    }

    public function getWorkingHoursFormattedAttribute(): string
    {
        if (!in_array($this->status, ['hadir', 'terlambat'], true) || !$this->check_in || !$this->check_out) {
            return '-';
        }

        $minutes = (int) round($this->working_hours * 60);
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return $hours > 0
            ? "{$hours} jam {$remainingMinutes} menit"
            : "{$remainingMinutes} menit";
    }

    // Accessor untuk format waktu masuk
    public function getCheckInFormattedAttribute()
    {
        return $this->check_in
            ? \Carbon\Carbon::parse($this->check_in)->format('H:i')
            : '-';
    }

    // Accessor untuk format waktu pulang
    public function getCheckOutFormattedAttribute()
    {
        return $this->check_out
            ? \Carbon\Carbon::parse($this->check_out)->format('H:i')
            : '-';
    }

    // Accessor untuk format tanggal lengkap (Indonesia)
    public function getDateFormattedAttribute()
    {
        return \Carbon\Carbon::parse($this->date)->isoFormat('D MMMM YYYY');
    }

    // Accessor untuk format tanggal pendek (Indonesia)
    public function getDateShortFormattedAttribute()
    {
        return \Carbon\Carbon::parse($this->date)->isoFormat('D MMM YYYY');
    }

    // Accessor untuk format hari (Indonesia)
    public function getDayNameAttribute()
    {
        return \Carbon\Carbon::parse($this->date)->isoFormat('dddd');
    }

    // Scope untuk filter berdasarkan status
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    // Scope untuk filter berdasarkan tanggal
    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    // Scope untuk filter berdasarkan range tanggal
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public static function statusForCheckIn(?string $checkInTime = null, ?User $user = null): string
    {
        $timezone = Setting::getTimezone();
        $checkInTime ??= Carbon::now($timezone)->format('H:i:s');
        $workStartTime = Carbon::parse(
            app(\App\Services\AttendanceScheduleService::class)->getWorkStartTime($user),
            $timezone
        );
        $actualTime = Carbon::parse($checkInTime, $timezone);

        return $actualTime->greaterThan($workStartTime->copy()->addMinutes(30))
            ? 'terlambat'
            : 'hadir';
    }

    public static function isCheckoutAllowed(?Carbon $time = null): bool
    {
        return app(\App\Services\AttendanceScheduleService::class)->canCheckOutAt($time, auth()->user());
    }

    public static function isCheckInAllowed(?Carbon $time = null): bool
    {
        return app(\App\Services\AttendanceScheduleService::class)->canCheckInAt($time, auth()->user());
    }
}
