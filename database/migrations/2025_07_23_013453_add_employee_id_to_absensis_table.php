<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('absensis') || !Schema::hasTable('employees')) {
            throw new RuntimeException('The absensis and employees tables must exist before adding employee_id.');
        }

        if (!Schema::hasColumn('absensis', 'employee_id')) {
            Schema::table('absensis', function (Blueprint $table) {
                $table->unsignedBigInteger('employee_id')->nullable();
            });
        }

        if (!Schema::hasIndex('absensis', ['employee_id'])) {
            Schema::table('absensis', function (Blueprint $table) {
                $table->index('employee_id');
            });
        }

        $hasEmployeeForeignKey = collect(Schema::getForeignKeys('absensis'))->contains(
            fn (array $foreignKey): bool => ($foreignKey['columns'] ?? []) === ['employee_id']
                && ($foreignKey['foreign_table'] ?? null) === 'employees'
        );

        if (!$hasEmployeeForeignKey) {
            $validEmployeeIds = DB::table('employees')->pluck('id');

            DB::table('absensis')
                ->whereNotNull('employee_id')
                ->whereNotIn('employee_id', $validEmployeeIds)
                ->update(['employee_id' => null]);

            Schema::table('absensis', function (Blueprint $table) {
                $table->foreign('employee_id')
                    ->references('id')
                    ->on('employees')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('absensis') || !Schema::hasColumn('absensis', 'employee_id')) {
            return;
        }

        $hasEmployeeForeignKey = collect(Schema::getForeignKeys('absensis'))->contains(
            fn (array $foreignKey): bool => ($foreignKey['columns'] ?? []) === ['employee_id']
                && ($foreignKey['foreign_table'] ?? null) === 'employees'
        );

        if ($hasEmployeeForeignKey) {
            Schema::table('absensis', function (Blueprint $table) {
                $table->dropForeign(['employee_id']);
            });
        }

        if (Schema::hasIndex('absensis', ['employee_id'])) {
            Schema::table('absensis', function (Blueprint $table) {
                $table->dropIndex(['employee_id']);
            });
        }

        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn('employee_id');
        });
    }
};
