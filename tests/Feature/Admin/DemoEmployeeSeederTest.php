<?php

namespace Tests\Feature\Admin;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoEmployeeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_added_to_employee_list_without_duplicate_accounts(): void
    {
        User::create([
            'name' => 'Karyawan 1',
            'email' => 'karyawan1@example.com',
            'password' => Hash::make('existing-password'),
            'role' => 'karyawan',
        ]);
        User::create([
            'name' => 'Karyawan 2',
            'email' => 'karyawan2@example.com',
            'password' => Hash::make('password'),
            'role' => 'karyawan',
        ]);

        Employee::create([
            'nik' => '0000000000000002',
            'nip' => 'KRY-001',
            'name' => 'Karyawan 1',
            'email' => 'karyawan1@example.com',
            'password' => Hash::make('existing-password'),
            'role' => 'karyawan',
        ]);
        Employee::create([
            'nik' => '0000000000000003',
            'nip' => 'KRY-002',
            'name' => 'Karyawan 2',
            'email' => 'karyawan2@example.com',
            'password' => Hash::make('password'),
            'role' => 'karyawan',
        ]);

        Employee::create([
            'nik' => 'DUMMY000000000001',
            'nip' => 'DEMO-000000000001',
            'name' => 'Karyawan Lama',
            'email' => 'lama@example.com',
            'password' => Hash::make('password'),
            'role' => 'karyawan',
        ]);

        $seeder = new UserSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('employees', 3);

        foreach ([
            'karyawan1@example.com' => 'karyawan',
            'karyawan2@example.com' => 'karyawan',
        ] as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $employee = Employee::where('email', $email)->firstOrFail();

            $this->assertSame($role, $employee->role);
            $this->assertSame($user->name, $employee->name);
            $this->assertNotSame(
                $email === 'karyawan1@example.com' ? '0000000000000002' : '0000000000000003',
                $employee->nik
            );
            $this->assertNotSame(
                $email === 'karyawan1@example.com' ? 'KRY-001' : 'KRY-002',
                $employee->nip
            );
            $this->assertNotSame('DUMMY000000000001', $employee->nik);
            $this->assertNotSame('DEMO-000000000001', $employee->nip);
            $this->assertTrue(Hash::check(
                $email === 'karyawan1@example.com' ? 'existing-password' : 'password',
                $employee->password
            ));
        }

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertDatabaseMissing('employees', ['email' => $admin->email]);

        Employee::create([
            'nik' => '0000000000000001',
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => $admin->password,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Karyawan 1')
            ->assertSee('Karyawan 2')
            ->assertDontSee('admin@example.com');

        $this->actingAs($admin)
            ->post(route('admin.employees.store'), [
                'nik' => '0000000000000002',
                'nip' => 'KRY-001',
                'name' => 'Karyawan Baru',
                'email' => 'karyawan.baru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => 'active',
                'role' => 'karyawan',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $this->assertDatabaseHas('employees', [
            'nik' => '0000000000000002',
            'nip' => 'KRY-001',
            'email' => 'karyawan.baru@example.com',
        ]);
    }
}
