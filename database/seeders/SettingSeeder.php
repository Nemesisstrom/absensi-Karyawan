<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::updateOrCreate(
            ['key' => 'company_name'],
            ['value' => 'PT Contoh Jaya Abadi']
        );

        Setting::updateOrCreate(
            ['key' => 'work_start_time'],
            ['value' => '08:00:00']
        );

        Setting::updateOrCreate(
            ['key' => 'work_end_time'],
            ['value' => '17:00:00']
        );

        Setting::updateOrCreate(
            ['key' => 'office_location'],
            ['value' => '-6.200000,106.816666']
        );

        Setting::updateOrCreate(
            ['key' => 'tolerance_radius'],
            ['value' => '100']
        );

        Setting::updateOrCreate(
            ['key' => 'attendance_location_mode'],
            ['value' => 'restricted']
        );

        Setting::updateOrCreate(
            ['key' => 'work_days'],
            ['value' => '1,2,3,4,5']
        );

        Setting::updateOrCreate(
            ['key' => 'holiday_dates'],
            ['value' => '']
        );

        Setting::updateOrCreate(
            ['key' => 'whatsapp_group'],
            ['value' => '']
        );
    }
}