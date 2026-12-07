<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_routes_require_authentication_and_the_correct_role(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->get(route('karyawan.dashboard'))
            ->assertRedirect(route('login'));

        $employee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($employee)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('karyawan.dashboard'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('karyawan.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_dashboard_displays_daily_attendance_statistics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-11 10:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->create(['role' => 'admin']);
        $employeeUser = User::factory()->create(['role' => 'karyawan']);
        $anotherEmployeeUser = User::factory()->create(['role' => 'karyawan']);

        foreach ([$employeeUser, $anotherEmployeeUser] as $index => $user) {
            Employee::create([
                'nik' => 'DASHBOARD-00' . ($index + 1),
                'name' => $user->name,
                'email' => $user->email,
                'password' => $user->password,
                'role' => 'karyawan',
                'status' => 'active',
            ]);
        }

        Absensi::create([
            'user_id' => $employeeUser->id,
            'date' => '2026-10-11',
            'status' => 'hadir',
        ]);
        Absensi::create([
            'user_id' => $anotherEmployeeUser->id,
            'date' => '2026-10-11',
            'status' => 'terlambat',
        ]);
        Absensi::create([
            'user_id' => $employeeUser->id,
            'date' => '2026-10-09',
            'status' => 'alpha',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Statistik Absensi Harian')
            ->assertDontSee('pwaInstructionsModal')
            ->assertDontSee('Cara Install Aplikasi')
            ->assertSee('Hadir Hari Ini')
            ->assertViewHas('totalKaryawan', 2)
            ->assertViewHas('hadirHariIni', 2)
            ->assertViewHas('tidakHadir', 0)
            ->assertViewHas('dailyStatistics', function ($statistics) {
                $this->assertCount(7, $statistics);
                $this->assertSame(1, $statistics[4]['alpha']);
                $this->assertSame(1, $statistics[6]['hadir']);
                $this->assertSame(1, $statistics[6]['terlambat']);

                return true;
            });
    }
}
