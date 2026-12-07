<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Services\AttendanceLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_tab_is_hidden_and_saving_other_settings_preserves_existing_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Setting::updateOrCreate(['key' => 'whatsapp_group'], ['value' => 'existing-group-id']);

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('notification-tab')
            ->assertDontSee('testWhatsAppBtn')
            ->assertDontSee('Notifikasi Aktif')
            ->assertSee('id="restricted-location-settings"', false)
            ->assertSee('id="unrestricted-location-note"', false)
            ->assertSee('updateLocationModeDisplay()', false)
            ->assertSee('id="map"', false)
            ->assertSee('leaflet@1.9.4/dist/leaflet.js', false)
            ->assertSee('tile.openstreetmap.org', false);

        $this->post(route('admin.settings.update'), [
            'company_name' => 'Perusahaan Uji',
            'company_address' => 'Alamat Uji',
            'company_email' => 'admin@example.test',
            'company_phone' => '08123456789',
            'work_start_time' => '08:00',
            'work_end_time' => '17:00',
            'timezone' => 'Asia/Jakarta',
            'time_format' => '24',
            'office_location' => '-6.200000,106.816666',
            'tolerance_radius' => 150,
            'attendance_location_mode' => 'restricted',
            'work_days' => [1, 2, 3, 4, 5],
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'key' => 'whatsapp_group',
            'value' => 'existing-group-id',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'attendance_location_mode',
            'value' => 'restricted',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'work_days',
            'value' => '1,2,3,4,5',
        ]);
    }

    public function test_admin_can_save_unrestricted_mode_and_maximum_radius(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'company_name' => 'Perusahaan Uji',
            'company_address' => 'Alamat Uji',
            'company_email' => 'admin@example.test',
            'company_phone' => '08123456789',
            'work_start_time' => '08:00',
            'work_end_time' => '17:00',
            'timezone' => 'Asia/Jakarta',
            'time_format' => '24',
            'office_location' => '-6.200000,106.816666',
            'tolerance_radius' => 100000,
            'attendance_location_mode' => 'unrestricted',
            'work_days' => [1, 2, 3, 4, 5],
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'key' => 'attendance_location_mode',
            'value' => 'unrestricted',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'tolerance_radius',
            'value' => '100000',
        ]);
        $this->assertTrue(app(AttendanceLocationService::class)->allowsAttendance(null, null));
        $this->assertTrue(app(AttendanceLocationService::class)->allowsAttendance(-33.8688, 151.2093));
    }

    public function test_office_location_requires_valid_latitude_and_longitude(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.settings.index'))
            ->post(route('admin.settings.update'), [
                'company_name' => 'Perusahaan Uji',
                'company_address' => 'Alamat Uji',
                'company_email' => 'admin@example.test',
                'company_phone' => '08123456789',
                'work_start_time' => '08:00',
                'work_end_time' => '17:00',
                'timezone' => 'Asia/Jakarta',
                'time_format' => '24',
                'office_location' => '123,999',
                'tolerance_radius' => 150,
            ])->assertSessionHasErrors('office_location');
    }
}