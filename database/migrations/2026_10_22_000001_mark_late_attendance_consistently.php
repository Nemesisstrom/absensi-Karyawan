<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        $workStartTime = DB::table('settings')
            ->where('key', 'work_start_time')
            ->value('value') ?? '08:00:00';
        $lateAfter = Carbon::parse($workStartTime)->addMinutes(30)->format('H:i:s');

        DB::table('absensis')
            ->where('status', 'hadir')
            ->whereNotNull('check_in')
            ->where('check_in', '>', $lateAfter)
            ->update(['status' => 'terlambat']);
    }

    public function down(): void
    {
        // Existing late records cannot be distinguished from rows updated here.
    }
};