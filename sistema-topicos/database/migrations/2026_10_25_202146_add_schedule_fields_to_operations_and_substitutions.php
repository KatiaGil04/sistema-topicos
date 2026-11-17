<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Nota: personnel_group_id ya lo crea la migración
     * 2026_10_24_120501_add_daily_scheduling_fields_to_operations_table,
     * por eso cada columna se agrega solo si no existe.
     */
    public function up(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            if (! Schema::hasColumn('operations', 'personnel_group_id')) {
                $table->foreignId('personnel_group_id')->nullable()->after('id')->constrained('personnel_groups')->nullOnDelete();
            }
            if (! Schema::hasColumn('operations', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()->after('shift')->constrained('shifts')->nullOnDelete();
            }
            if (! Schema::hasColumn('operations', 'zone_id')) {
                $table->foreignId('zone_id')->nullable()->after('zone')->constrained('zones')->nullOnDelete();
            }
            if (! Schema::hasColumn('operations', 'vehicle_id')) {
                $table->foreignId('vehicle_id')->nullable()->after('vehicle')->constrained('vehicles')->nullOnDelete();
            }
        });

        if (! Schema::hasColumn('operation_substitutions', 'description')) {
            Schema::table('operation_substitutions', function (Blueprint $table) {
                $table->text('description')->nullable()->after('reason');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * personnel_group_id no se elimina aquí: lo revierte
     * la migración 2026_10_24_120501, que es la que lo crea.
     */
    public function down(): void
    {
        if (Schema::hasColumn('operation_substitutions', 'description')) {
            Schema::table('operation_substitutions', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }

        Schema::table('operations', function (Blueprint $table) {
            foreach (['shift_id', 'zone_id', 'vehicle_id'] as $column) {
                if (Schema::hasColumn('operations', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });
    }
};
