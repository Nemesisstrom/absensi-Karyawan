<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            if (DB::connection()->getDriverName() !== 'sqlite') {
                $table->string('status')->default('alpha')->change();
            }
            $table->string('keterangan')->nullable();
        });
    }

    public function down(): void
    {
        DB::table('absensis')
            ->whereIn('status', ['izin', 'sakit', 'cuti'])
            ->update(['status' => 'alpha']);

        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn('keterangan');
            if (DB::connection()->getDriverName() !== 'sqlite') {
                $table->enum('status', ['hadir', 'alpha', 'terlambat'])->default('alpha')->change();
            }
        });
    }
};