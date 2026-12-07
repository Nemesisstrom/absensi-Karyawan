<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('work_schedule_mode', 20)->default('company');
            $table->time('work_start_time')->nullable();
            $table->time('work_end_time')->nullable();
            $table->string('work_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'work_schedule_mode',
                'work_start_time',
                'work_end_time',
                'work_days',
            ]);
        });
    }
};
