<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
        ]);

        if (Artisan::call('absensi:mark-absent') !== 0) {
            throw new \RuntimeException('Gagal memproses Alpha setelah seeding akun.');
        }
    }
}
