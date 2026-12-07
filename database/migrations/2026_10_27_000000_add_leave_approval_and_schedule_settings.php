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
            $table->uuid('leave_request_id')->nullable()->index();
            $table->string('leave_type', 20)->nullable();
            $table->string('leave_status', 20)->nullable()->index();
            $table->string('leave_reason')->nullable();
            $table->timestamp('leave_requested_at')->nullable();
            $table->foreignId('leave_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('leave_decided_at')->nullable();
        });

        foreach ([
            'attendance_location_mode' => 'restricted',
            'work_days' => '1,2,3,4,5',
            'holiday_dates' => '',
        ] as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropForeign(['leave_decided_by']);
            $table->dropIndex(['leave_request_id']);
            $table->dropIndex(['leave_status']);
            $table->dropColumn([
                'leave_request_id',
                'leave_type',
                'leave_status',
                'leave_reason',
                'leave_requested_at',
                'leave_decided_by',
                'leave_decided_at',
            ]);
        });

        DB::table('settings')->whereIn('key', [
            'attendance_location_mode',
            'work_days',
            'holiday_dates',
        ])->delete();
    }
};
