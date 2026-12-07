<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;
use Database\Seeders\DatabaseSeeder;

class AlphaAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_alpha_is_created_only_after_end_of_checkout_window(): void
    {
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        Setting::updateOrCreate(['key' => 'holiday_dates'], ['value' => '']);
        $employee = User::factory()->create(['role' => 'karyawan']);

        Carbon::setTestNow(Carbon::parse('2026-10-27 17:30:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertFalse(Absensi::where('user_id', $employee->id)->whereDate('date', '2026-10-27')->exists());

        Carbon::setTestNow(Carbon::parse('2026-10-27 17:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertTrue(Absensi::where('user_id', $employee->id)
            ->whereDate('date', '2026-10-27')
            ->where('status', 'alpha')
            ->exists());
    }

    public function test_database_seeding_processes_alpha_for_seeded_accounts_after_the_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-27 21:00:00', 'Asia/Jakarta'));

        Artisan::call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        foreach (['karyawan1@example.com', 'karyawan2@example.com'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertDatabaseHas('absensis', [
                'user_id' => $user->id,
                'date' => '2026-10-27',
                'status' => 'alpha',
            ]);
        }
    }

    public function test_scheduled_alpha_skips_valid_attendance_approved_leave_and_preserves_pending_leave(): void
    {
        Setting::updateOrCreate(['key' => 'work_start_time'], ['value' => '08:00:00']);
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        Setting::updateOrCreate(['key' => 'holiday_dates'], ['value' => '']);
        Carbon::setTestNow(Carbon::parse('2026-10-27 17:31:00', 'Asia/Jakarta'));

        $absent = User::factory()->create(['role' => 'karyawan']);
        $present = User::factory()->create(['role' => 'karyawan']);
        $approvedLeave = User::factory()->create(['role' => 'karyawan']);
        $pendingLeave = User::factory()->create(['role' => 'karyawan']);
        $rejectedLeave = User::factory()->create(['role' => 'karyawan']);

        Absensi::create([
            'user_id' => $present->id,
            'date' => '2026-10-27',
            'status' => 'hadir',
            'check_in' => '08:10:00',
        ]);
        Absensi::create([
            'user_id' => $approvedLeave->id,
            'date' => '2026-10-27',
            'status' => 'cuti',
            'leave_status' => 'approved',
            'leave_type' => 'cuti',
        ]);
        Absensi::create([
            'user_id' => $pendingLeave->id,
            'date' => '2026-10-27',
            'status' => 'pending',
            'leave_status' => 'pending',
            'leave_type' => 'izin',
            'leave_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        Absensi::create([
            'user_id' => $rejectedLeave->id,
            'date' => '2026-10-27',
            'status' => 'cuti',
            'leave_status' => 'rejected',
            'leave_type' => 'cuti',
            'leave_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        Artisan::call('absensi:mark-absent');
        Artisan::call('absensi:mark-absent');

        $this->assertTrue(Absensi::where('user_id', $absent->id)
            ->whereDate('date', '2026-10-27')
            ->where('status', 'alpha')
            ->exists());
        $this->assertDatabaseHas('absensis', [
            'user_id' => $present->id,
            'status' => 'hadir',
        ]);
        $this->assertDatabaseHas('absensis', [
            'user_id' => $approvedLeave->id,
            'status' => 'cuti',
            'leave_status' => 'approved',
        ]);
        $this->assertSame('pending', Absensi::where('user_id', $pendingLeave->id)->firstOrFail()->leave_status);
        $this->assertSame('alpha', Absensi::where('user_id', $pendingLeave->id)->firstOrFail()->status);
        $this->assertSame('rejected', Absensi::where('user_id', $rejectedLeave->id)->firstOrFail()->leave_status);
        $this->assertSame('alpha', Absensi::where('user_id', $rejectedLeave->id)->firstOrFail()->status);
        $this->assertSame(1, Absensi::where('user_id', $absent->id)->whereDate('date', '2026-10-27')->count());
    }

    public function test_alpha_is_not_created_on_nonworking_days_or_configured_holidays(): void
    {
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        Setting::updateOrCreate(['key' => 'holiday_dates'], ['value' => "2026-10-27\n"]);
        $employee = User::factory()->create(['role' => 'karyawan']);

        Carbon::setTestNow(Carbon::parse('2026-10-24 17:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertFalse(Absensi::where('user_id', $employee->id)->whereDate('date', '2026-10-24')->exists());

        Carbon::setTestNow(Carbon::parse('2026-10-27 17:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertFalse(Absensi::where('user_id', $employee->id)->whereDate('date', '2026-10-27')->exists());
    }

    public function test_alpha_uses_employee_schedule_and_is_visible_in_admin_report(): void
    {
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        Setting::updateOrCreate(['key' => 'holiday_dates'], ['value' => '']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        Employee::create([
            'nik' => 'ALPHA-' . $employee->id,
            'name' => $employee->name,
            'email' => $employee->email,
            'password' => $employee->password,
            'status' => 'active',
            'role' => 'karyawan',
            'work_schedule_mode' => 'custom',
            'work_start_time' => '09:00:00',
            'work_end_time' => '18:00:00',
            'work_days' => '1,2,3,4,5',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-27 17:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertDatabaseMissing('absensis', [
            'user_id' => $employee->id,
            'date' => '2026-10-27',
            'status' => 'alpha',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-27 18:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');
        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'date' => '2026-10-27',
            'status' => 'alpha',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        foreach (range(1, 21) as $index) {
            $otherEmployee = User::factory()->create(['role' => 'karyawan']);
            Absensi::create([
                'user_id' => $otherEmployee->id,
                'date' => '2026-10-28',
                'status' => 'hadir',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.absensis.raport', [
                'month' => '2026-10',
                'employee_id' => $employee->id,
            ]))
            ->assertOk()
            ->assertViewHas('absensis', fn ($absensis) => $absensis->contains(
                fn (Absensi $attendance) => $attendance->user_id === $employee->id
                    && $attendance->status === 'alpha'
            ))
            ->assertSee('badge bg-danger">1', false);

        $export = $this->actingAs($admin)->post(route('admin.reports.generate'), [
            'start_date' => '2026-10-27',
            'end_date' => '2026-10-27',
            'employee_id' => $employee->id,
            'format' => 'excel',
        ]);
        $export->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'alpha-report-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $export->getContent());
        $archive = new \ZipArchive();
        $this->assertSame(true, $archive->open($path, \ZipArchive::CHECKCONS));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $archive->close();
        unlink($path);
        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('Alpha', $sheet);
    }

    public function test_alpha_skips_employee_without_a_work_schedule(): void
    {
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        Employee::create([
            'nik' => 'ALPHA-' . $employee->id,
            'name' => $employee->name,
            'email' => $employee->email,
            'password' => $employee->password,
            'status' => 'active',
            'role' => 'karyawan',
            'work_schedule_mode' => 'none',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-27 18:31:00', 'Asia/Jakarta'));
        Artisan::call('absensi:mark-absent');

        $this->assertDatabaseMissing('absensis', [
            'user_id' => $employee->id,
            'date' => '2026-10-27',
            'status' => 'alpha',
        ]);
    }

    public function test_alpha_command_is_registered_for_every_minute_scheduler_runs(): void
    {
        $schedule = new Schedule();
        $kernel = app(\App\Console\Kernel::class);
        $method = new \ReflectionMethod($kernel, 'schedule');
        $method->setAccessible(true);
        $method->invoke($kernel, $schedule);
        $alphaEvent = collect($schedule->events())->first(
            fn ($event) => str_contains($event->command ?? '', 'absensi:mark-absent')
        );

        $this->assertNotNull($alphaEvent);
        $this->assertSame('* * * * *', $alphaEvent->expression);
    }
}
