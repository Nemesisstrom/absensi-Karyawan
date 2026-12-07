<?php

namespace Tests\Feature\Admin;

use App\Models\Employee;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_employee_form_does_not_offer_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.employees.create'))
            ->assertOk()
            ->assertDontSee('value="admin"', false)
            ->assertSee('<option value="" disabled selected>Pilih status</option>', false)
            ->assertDontSee('name="role"', false);
    }

    public function test_employee_created_by_admin_can_log_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.employees.store'), [
                'nik' => '1234567890123456',
                'name' => 'Karyawan Baru',
                'email' => 'karyawan@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => 'active',
                'role' => 'karyawan',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $employee = Employee::where('email', 'karyawan@example.com')->firstOrFail();
        $user = User::where('email', 'karyawan@example.com')->firstOrFail();

        $this->assertSame($employee->password, $user->password);
        $this->post('/logout');

        $response = $this->post('/login', [
            'email' => 'karyawan@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/karyawan/dashboard');
    }

    public function test_employee_creation_cannot_create_an_admin_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.employees.store'), [
                'nik' => '1234567890123456',
                'name' => 'Akun Baru',
                'email' => 'akun.baru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => 'active',
                'role' => 'admin',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'akun.baru@example.com',
            'role' => 'karyawan',
        ]);
        $this->assertDatabaseHas('employees', [
            'email' => 'akun.baru@example.com',
            'role' => 'karyawan',
        ]);
    }

    public function test_editing_employee_updates_login_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'nik' => '1234567890123456',
            'name' => 'Karyawan Baru',
            'email' => 'karyawan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'active',
            'role' => 'karyawan',
        ]);

        $employee = Employee::where('email', 'karyawan@example.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertDontSee('value="admin"', false)
            ->assertDontSee('name="role"', false);

        $this->put(route('admin.employees.update', $employee), [
            'nik' => $employee->nik,
            'name' => 'Karyawan Diperbarui',
            'email' => 'karyawan.baru@example.com',
            'password' => 'password456',
            'password_confirmation' => 'password456',
            'status' => 'active',
            'role' => 'admin',
        ])->assertRedirect(route('admin.employees.index'));

        $user = User::where('email', 'karyawan.baru@example.com')->firstOrFail();
        $this->assertSame('Karyawan Diperbarui', $user->name);
        $this->assertSame('karyawan', $employee->fresh()->role);
        $this->assertSame('karyawan', $user->role);

        $this->post('/logout');
        $response = $this->post('/login', [
            'email' => 'karyawan.baru@example.com',
            'password' => 'password456',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/karyawan/dashboard');
    }

    public function test_employee_creation_rejects_email_already_used_by_a_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['email' => 'already-used@example.com']);

        $this->actingAs($admin)
            ->from('/admin/employees/create')
            ->post(route('admin.employees.store'), [
                'nik' => '1234567890123456',
                'name' => 'Karyawan Baru',
                'email' => 'already-used@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => 'active',
                'role' => 'karyawan',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('employees', [
            'email' => 'already-used@example.com',
        ]);
    }

    public function test_admin_can_download_a_pdf_of_the_employee_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Employee::create([
            'nik' => '1234567890123456',
            'nip' => 'EMP-001',
            'name' => 'Karyawan PDF',
            'email' => 'pdf@example.com',
            'password' => 'password123',
            'role' => 'karyawan',
            'status' => 'active',
        ]);
        Employee::create([
            'nik' => '1234567890123457',
            'name' => 'Akun Admin',
            'email' => 'admin-employee@example.com',
            'password' => 'password123',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee(route('admin.employees.export-pdf'), false);

        $response = $this->actingAs($admin)
            ->get(route('admin.employees.export-pdf', ['search' => 'Karyawan PDF']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString('attachment; filename=daftar-karyawan-', $response->headers->get('content-disposition'));
        $this->assertStringEndsWith('.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_employee_detail_shows_accurate_monthly_attendance_totals_without_device_or_inactive_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::create([
            'nik' => '1234567890123456',
            'name' => 'Statistik Uji',
            'email' => 'statistik@example.com',
            'password' => 'password123',
            'role' => 'karyawan',
            'status' => 'active',
        ]);
        $user = User::factory()->create([
            'name' => 'Statistik Uji',
            'email' => 'statistik@example.com',
            'role' => 'karyawan',
        ]);

        $day = 1;
        foreach (['hadir' => 2, 'terlambat' => 3, 'izin' => 4, 'sakit' => 6, 'alpha' => 5] as $status => $count) {
            for ($index = 0; $index < $count; $index++, $day++) {
                Absensi::create([
                    'user_id' => $user->id,
                    'date' => now()->startOfMonth()->addDays($day - 1)->toDateString(),
                    'status' => $status,
                ]);
            }
        }

        $this->actingAs($admin)->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertSee('data-statistic="hadir">2', false)
            ->assertSee('data-statistic="terlambat">3', false)
            ->assertSee('data-statistic="izin">4', false)
            ->assertSee('data-statistic="sakit">6', false)
            ->assertSee('data-statistic="alpha">5', false)
            ->assertDontSee('Device Fingerprint')
            ->assertDontSee('Kirim Email')
            ->assertDontSee('Kirim WhatsApp');

        $this->actingAs($admin)->get(route('admin.employees.index'))
            ->assertOk()
            ->assertDontSee('Lihat Device');
    }

    public function test_admin_can_deactivate_and_reactivate_employee_without_deleting_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'karyawan']);
        $employee = Employee::create([
            'nik' => 'STATUS-' . $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'role' => 'karyawan',
            'status' => 'active',
        ]);
        $attendance = Absensi::create([
            'user_id' => $user->id,
            'date' => '2026-10-22',
            'status' => 'hadir',
            'check_in' => '08:00:00',
        ]);

        $this->actingAs($admin)->patch(route('admin.employees.status', $employee), [
            'status' => 'inactive',
        ])->assertRedirect(route('admin.employees.index'));

        $this->assertSame('inactive', $employee->fresh()->status);
        $this->assertFalse((bool) $user->fresh()->is_active);
        $user->refresh();
        $this->actingAs($user)->get(route('karyawan.dashboard'))->assertForbidden();
        $this->assertDatabaseHas('absensis', ['id' => $attendance->id, 'status' => 'hadir']);

        $this->actingAs($admin)->patch(route('admin.employees.status', $employee), [
            'status' => 'active',
        ])->assertRedirect(route('admin.employees.index'));

        $this->assertSame('active', $employee->fresh()->status);
        $this->assertTrue((bool) $user->fresh()->is_active);
        $user->refresh();
        $this->actingAs($user)->get(route('karyawan.dashboard'))->assertOk();
    }
}
