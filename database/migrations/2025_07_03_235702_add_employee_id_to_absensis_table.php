<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Kept as a no-op because this migration runs before the absensis table exists.
        // The schema change is applied by the migration dated after create_absensis_table.
    }

    public function down(): void
    {
    }
};
