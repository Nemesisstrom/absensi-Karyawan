<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeSelfProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_update_personal_profile_without_changing_admin_managed_fields(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $employee = Employee::create([
            'nik' => 'SELF-' . $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'role' => 'karyawan',
            'status' => 'active',
            'jabatan' => 'Staff',
            'work_schedule_mode' => 'company',
        ]);

        $this->actingAs($user)
            ->get(route('karyawan.profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil')
            ->assertSee('name="no_hp"', false)
            ->assertSee('name="alamat"', false)
            ->assertDontSee('Device Fingerprint')
            ->assertDontSee('fingerprint')
            ->assertDontSee('admin.settings.index')
            ->assertDontSee('admin.employees.index')
            ->assertDontSee('admin.absensis.index');

        $this->actingAs($user)->put(route('karyawan.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'nama.baru@example.test',
            'no_hp' => '08123456789',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1995-02-10',
            'jenis_kelamin' => 'P',
            'status_perkawinan' => 'belum_kawin',
            'alamat' => 'Alamat rumah',
            'pendidikan_terakhir' => 'S1',
        ])->assertRedirect(route('karyawan.profile.show'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertSame('nama.baru@example.test', $user->fresh()->email);
        $this->assertSame('nama.baru@example.test', $employee->fresh()->email);
        $this->assertSame('Bandung', $employee->fresh()->tempat_lahir);
        $this->assertSame('S1', $employee->fresh()->pendidikan_terakhir);
        $this->assertSame('Staff', $employee->fresh()->jabatan);
        $this->assertSame('company', $employee->fresh()->work_schedule_mode);

        $this->actingAs($user)
            ->get(route('karyawan.profile.show'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertDontSee('Device Fingerprint')
            ->assertDontSee('fingerprint')
            ->assertDontSee('IP Address Terakhir')
            ->assertDontSee('Aksi Cepat')
            ->assertDontSee(route('admin.settings.index'), false);
    }

    public function test_employee_cannot_edit_another_account_profile(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        User::factory()->create(['email' => 'already-used@example.test']);
        $this->actingAs($employee)
            ->put(route('karyawan.profile.update'), [
                'name' => 'Changed',
                'email' => 'already-used@example.test',
                'no_hp' => '08123456789',
                'role' => 'admin',
                'status' => 'inactive',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('karyawan', $employee->fresh()->role);
    }

    public function test_employee_password_change_stays_in_sync_with_the_employee_record(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $employee = Employee::create([
            'nik' => 'PASS-' . $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'role' => 'karyawan',
            'status' => 'active',
        ]);

        $this->actingAs($user)->put(route('karyawan.profile.password'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertTrue(Hash::check('new-password-123', $employee->fresh()->password));
    }
}
