<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_employee_navigation_links_to_their_profile_edit_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $adminNavigation = view('layouts.navigation')->render();
        $this->assertStringContainsString(route('admin.profile.edit'), $adminNavigation);
        $this->get(route('admin.profile.edit'))->assertOk();
        $this->get(route('admin.profile.show'))
            ->assertOk()
            ->assertDontSee('Device Fingerprint')
            ->assertDontSee('IP Address Terakhir')
            ->assertDontSee('Browser Info')
            ->assertDontSee('Keamanan Profil')
            ->assertSee('Aksi Cepat');

        $employee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($employee);

        $employeeNavigation = view('layouts.navigation')->render();
        $this->assertStringContainsString(route('karyawan.profile.edit'), $employeeNavigation);
        $this->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee(route('karyawan.profile.show'), false)
            ->assertDontSee(route('admin.profile.show'), false);
        $this->get(route('karyawan.profile.edit'))
            ->assertOk()
            ->assertSee(route('karyawan.profile.update'), false)
            ->assertSee(route('karyawan.profile.password'), false);
        $this->get(route('karyawan.profile.show'))
            ->assertOk()
            ->assertSee(route('karyawan.profile.edit'), false)
            ->assertSee(route('karyawan.dashboard'), false);
    }
}