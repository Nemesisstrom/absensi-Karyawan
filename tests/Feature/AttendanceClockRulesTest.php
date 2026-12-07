<?php

namespace Tests\Feature;

use App\Http\Middleware\DeviceFingerprintMiddleware;
use App\Models\Absensi;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceClockRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_late_check_in_is_saved_as_late_and_counted_as_present(): void
    {
        $this->setWorkTime('2026-10-22 08:31:00');
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'location' => 'office',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');

        $attendance = Absensi::where('user_id', $employee->id)->firstOrFail();
        $this->assertSame('terlambat', $attendance->status);
        $this->assertSame(1, $employee->absensis()->whereIn('status', ['hadir', 'terlambat'])->count());

        $this->actingAs($employee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Terlambat Bulan Ini');
    }

    public function test_check_in_opens_at_schedule_start_and_is_not_late_through_the_first_30_minutes(): void
    {
        $this->setWorkTime('2026-10-22 07:59:00');
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('error');

        Carbon::setTestNow(Carbon::parse('2026-10-22 08:00:00', 'Asia/Jakarta'));
        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'status' => 'hadir',
            'check_in' => '08:00:00',
        ]);

        $onTimeEmployee = User::factory()->create(['role' => 'karyawan']);
        Carbon::setTestNow(Carbon::parse('2026-10-22 08:30:00', 'Asia/Jakarta'));
        $this->actingAs($onTimeEmployee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('absensis', [
            'user_id' => $onTimeEmployee->id,
            'status' => 'hadir',
            'check_in' => '08:30:00',
        ]);
    }

    public function test_manual_check_in_requires_location_inside_office_radius(): void
    {
        $this->setWorkTime('2026-10-22 08:00:00');
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('checkin-form', false)
            ->assertSee('getCurrentPosition', false)
            ->assertSee('Mode lokasi Restricted aktif.');

        $this->actingAs($employee)->from(route('karyawan.dashboard'))->post(route('karyawan.absensi.store'), [
            'type' => 'in',
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0.01,
            'longitude' => 0,
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('absensis', [
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'check_in' => '08:00:00',
        ]);

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0.0001,
            'longitude' => 0,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'location_in' => '0.0001000,0.0000000',
        ]);
    }

    public function test_qr_fingerprint_and_api_check_ins_reject_locations_outside_radius(): void
    {
        $this->setWorkTime('2026-10-22 08:00:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $coordinates = ['latitude' => 0.01, 'longitude' => 0];

        $this->actingAs($employee)->postJson(route('karyawan.absensi.scan-qr'), [
            'qr_data' => json_encode([
                'user_id' => $employee->id,
                'date' => now('Asia/Jakarta')->toDateString(),
                'timestamp' => now('Asia/Jakarta')->timestamp,
            ]),
            ...$coordinates,
        ])->assertForbidden();

        $this->actingAs($employee)->postJson(route('karyawan.absensi.store-fingerprint'), [
            'type' => 'in',
            'fingerprint_data' => 'test-device',
            ...$coordinates,
        ])->assertForbidden();

        $this->withoutMiddleware(DeviceFingerprintMiddleware::class)
            ->actingAs($employee, 'sanctum')
            ->postJson('/api/absensi/check-in', [
                'qr_code' => json_encode([
                    'user_id' => $employee->id,
                    'date' => now('Asia/Jakarta')->toDateString(),
                    'timestamp' => now('Asia/Jakarta')->timestamp,
                ]),
                'location' => 'office',
                ...$coordinates,
            ])->assertForbidden();

        $this->assertDatabaseMissing('absensis', [
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'check_in' => '08:00:00',
        ]);
    }

    public function test_checkout_is_disabled_and_rejected_before_work_end_but_allowed_at_work_end(): void
    {
        $this->setWorkTime('2026-10-22 16:59:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $attendance = $this->createCheckedInAttendance($employee);

        $this->actingAs($employee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('disabled')
            ->assertSee('Absen pulang tersedia mulai pukul 17:00.');
        $this->actingAs($employee)->get(route('karyawan.absensi.fingerprint'))
            ->assertOk()
            ->assertSee('disabled')
            ->assertSee('Absen pulang tersedia mulai pukul 17:00.');

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'location' => 'office',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('error');

        $this->assertNull($attendance->fresh()->check_out);

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'location' => 'office',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');

        $this->assertNotNull($attendance->fresh()->check_out);
    }

    public function test_checkout_is_allowed_through_30_minutes_after_end_and_rejected_afterwards(): void
    {
        $this->setWorkTime('2026-10-22 17:30:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $attendance = $this->createCheckedInAttendance($employee);

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');
        $this->assertSame('17:30:00', $attendance->fresh()->check_out->format('H:i:s'));

        $anotherEmployee = User::factory()->create(['role' => 'karyawan']);
        $anotherAttendance = $this->createCheckedInAttendance($anotherEmployee);
        Carbon::setTestNow(Carbon::parse('2026-10-22 17:31:00', 'Asia/Jakarta'));
        $this->actingAs($anotherEmployee)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('error');
        $this->assertNull($anotherAttendance->fresh()->check_out);
    }

    public function test_check_in_is_locked_after_the_checkout_deadline_across_all_entrypoints(): void
    {
        $this->setWorkTime('2026-10-22 17:30:00');
        Setting::updateOrCreate(['key' => 'attendance_location_mode'], ['value' => 'unrestricted']);
        $onDeadlineEmployee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($onDeadlineEmployee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:31:00', 'Asia/Jakarta'));
        $manualEmployee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($manualEmployee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('disabled')
            ->assertSee('Batas waktu absen masuk sudah terlewati pada pukul 17:30.');
        $this->actingAs($manualEmployee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('absensis', ['user_id' => $manualEmployee->id]);

        $qrEmployee = User::factory()->create(['role' => 'karyawan']);
        $qrData = [
            'user_id' => $qrEmployee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'timestamp' => now('Asia/Jakarta')->timestamp,
        ];
        $this->actingAs($qrEmployee)->postJson(route('karyawan.absensi.scan-qr'), [
            'qr_data' => json_encode($qrData),
        ])->assertForbidden();

        $fingerprintEmployee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($fingerprintEmployee)->postJson(route('karyawan.absensi.store-fingerprint'), [
            'type' => 'in',
            'fingerprint_data' => 'test-device',
        ])->assertForbidden();

        $apiEmployee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($apiEmployee, 'sanctum')->postJson('/api/absensi/check-in', [
            'qr_code' => json_encode([
                'user_id' => $apiEmployee->id,
                'date' => now('Asia/Jakarta')->toDateString(),
                'timestamp' => now('Asia/Jakarta')->timestamp,
            ]),
        ])->assertForbidden();
    }

    public function test_unrestricted_location_allows_attendance_without_gps_but_keeps_schedule_rules(): void
    {
        $this->setWorkTime('2026-10-22 07:59:00');
        Setting::updateOrCreate(['key' => 'attendance_location_mode'], ['value' => 'unrestricted']);
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Mode lokasi Unrestricted aktif.')
            ->assertSee('GPS bersifat opsional');

        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('absensis', ['user_id' => $employee->id]);

        Carbon::setTestNow(Carbon::parse('2026-10-22 08:00:00', 'Asia/Jakarta'));
        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $this->actingAs($employee)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'location_in' => null,
            'location_out' => null,
        ]);
    }

    public function test_unrestricted_mode_allows_api_and_fingerprint_in_and_out_without_gps(): void
    {
        $this->setWorkTime('2026-10-22 08:00:00');
        Setting::updateOrCreate(['key' => 'attendance_location_mode'], ['value' => 'unrestricted']);

        $apiEmployee = User::factory()->create(['role' => 'karyawan']);
        $qrCode = json_encode([
            'user_id' => $apiEmployee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'timestamp' => now('Asia/Jakarta')->timestamp,
        ]);
        $this->withoutMiddleware(DeviceFingerprintMiddleware::class)
            ->actingAs($apiEmployee, 'sanctum')
            ->postJson('/api/absensi/check-in', ['qr_code' => $qrCode])
            ->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $qrCode = json_encode([
            'user_id' => $apiEmployee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'timestamp' => now('Asia/Jakarta')->timestamp,
        ]);
        $this->withoutMiddleware(DeviceFingerprintMiddleware::class)
            ->actingAs($apiEmployee, 'sanctum')
            ->postJson('/api/absensi/check-out', ['qr_code' => $qrCode])
            ->assertOk();
        $this->assertDatabaseHas('absensis', [
            'user_id' => $apiEmployee->id,
            'location_in' => null,
            'location_out' => null,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-22 08:00:00', 'Asia/Jakarta'));
        $qrEmployee = User::factory()->create(['role' => 'karyawan']);
        $qrData = [
            'user_id' => $qrEmployee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'timestamp' => now('Asia/Jakarta')->timestamp,
        ];
        $this->actingAs($qrEmployee)->postJson(route('karyawan.absensi.scan-qr'), [
            'qr_data' => json_encode($qrData),
        ])->assertOk()->assertJson(['type' => 'check_in']);

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $qrData['timestamp'] = now('Asia/Jakarta')->timestamp;
        $this->actingAs($qrEmployee)->postJson(route('karyawan.absensi.scan-qr'), [
            'qr_data' => json_encode($qrData),
        ])->assertOk()->assertJson(['type' => 'check_out']);

        Carbon::setTestNow(Carbon::parse('2026-10-22 08:00:00', 'Asia/Jakarta'));
        $fingerprintEmployee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($fingerprintEmployee)->postJson(route('karyawan.absensi.store-fingerprint'), [
            'type' => 'in',
            'fingerprint_data' => 'test-device',
        ])->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $this->actingAs($fingerprintEmployee)->postJson(route('karyawan.absensi.store-fingerprint'), [
            'type' => 'out',
            'fingerprint_data' => 'test-device',
        ])->assertOk();
        $this->assertDatabaseHas('absensis', [
            'user_id' => $fingerprintEmployee->id,
            'location_in' => null,
            'location_out' => null,
        ]);
    }

    public function test_check_in_and_checkout_use_the_employee_schedule(): void
    {
        $this->setWorkTime('2026-10-22 08:00:00');
        $employeeUser = User::factory()->create(['role' => 'karyawan']);
        Employee::create([
            'nik' => 'CLOCK-' . $employeeUser->id,
            'name' => $employeeUser->name,
            'email' => $employeeUser->email,
            'password' => $employeeUser->password,
            'role' => 'karyawan',
            'status' => 'active',
            'work_schedule_mode' => 'custom',
            'work_start_time' => '09:00:00',
            'work_end_time' => '18:00:00',
            'work_days' => '1,2,3,4,5',
        ]);

        $this->actingAs($employeeUser)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('error');

        Carbon::setTestNow(Carbon::parse('2026-10-22 09:00:00', 'Asia/Jakarta'));
        $this->actingAs($employeeUser)->post(route('karyawan.absensi.store'), [
            'type' => 'in',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::parse('2026-10-22 17:00:00', 'Asia/Jakarta'));
        $this->actingAs($employeeUser)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('error');

        Carbon::setTestNow(Carbon::parse('2026-10-22 18:00:00', 'Asia/Jakarta'));
        $this->actingAs($employeeUser)->post(route('karyawan.absensi.store'), [
            'type' => 'out',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertSessionHas('success');
    }

    public function test_fingerprint_and_api_checkout_are_rejected_before_work_end(): void
    {
        $this->setWorkTime('2026-10-22 16:59:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $attendance = $this->createCheckedInAttendance($employee);

        $this->actingAs($employee)->postJson(route('karyawan.absensi.store-fingerprint'), [
            'type' => 'out',
            'fingerprint_data' => 'test-device',
            'latitude' => 0,
            'longitude' => 0,
        ])->assertForbidden();

        $this->withoutMiddleware(DeviceFingerprintMiddleware::class)
            ->actingAs($employee, 'sanctum')
            ->postJson('/api/absensi/check-out', [
                'qr_code' => json_encode([
                    'user_id' => $employee->id,
                    'date' => now('Asia/Jakarta')->toDateString(),
                    'timestamp' => now('Asia/Jakarta')->timestamp,
                ]),
                'location' => 'office',
                'latitude' => 0,
                'longitude' => 0,
            ])->assertForbidden();

        $this->assertNull($attendance->fresh()->check_out);
    }

    public function test_api_check_in_overwrites_alpha_with_late_status(): void
    {
        $this->setWorkTime('2026-10-22 08:31:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        Absensi::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'status' => 'alpha',
        ]);

        $response = $this->withoutMiddleware(DeviceFingerprintMiddleware::class)
            ->actingAs($employee, 'sanctum')
            ->postJson('/api/absensi/check-in', [
                'qr_code' => json_encode([
                    'user_id' => $employee->id,
                    'date' => now('Asia/Jakarta')->toDateString(),
                    'timestamp' => now('Asia/Jakarta')->timestamp,
                ]),
                'location' => 'office',
                'latitude' => 0,
                'longitude' => 0,
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'status' => 'terlambat',
            'check_in' => '08:31:00',
        ]);
    }

    public function test_qr_checkout_is_rejected_before_work_end(): void
    {
        $this->setWorkTime('2026-10-22 16:59:00');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $attendance = $this->createCheckedInAttendance($employee);

        $response = $this->actingAs($employee)->postJson(route('karyawan.absensi.scan-qr'), [
            'qr_data' => json_encode([
                'user_id' => $employee->id,
                'date' => now('Asia/Jakarta')->toDateString(),
                'timestamp' => now('Asia/Jakarta')->timestamp,
            ]),
            'latitude' => 0,
            'longitude' => 0,
        ]);

        $response->assertForbidden();
        $this->assertNull($attendance->fresh()->check_out);
    }

    public function test_admin_manual_late_check_in_is_saved_as_late(): void
    {
        $this->setWorkTime('2026-10-22 12:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)->post(route('admin.absensis.manual'), [
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'status' => 'hadir',
            'check_in' => '08:31',
        ])->assertRedirect();

        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'status' => 'terlambat',
        ]);
    }

    private function createCheckedInAttendance(User $employee): Absensi
    {
        return Absensi::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'check_in' => '08:00:00',
            'status' => 'hadir',
        ]);
    }

    private function setWorkTime(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, 'Asia/Jakarta'));
        Setting::updateOrCreate(['key' => 'work_start_time'], ['value' => '08:00:00']);
        Setting::updateOrCreate(['key' => 'work_end_time'], ['value' => '17:00:00']);
        Setting::updateOrCreate(['key' => 'timezone'], ['value' => 'Asia/Jakarta']);
        Setting::updateOrCreate(['key' => 'office_location'], ['value' => '0,0']);
        Setting::updateOrCreate(['key' => 'tolerance_radius'], ['value' => '100']);
    }
}