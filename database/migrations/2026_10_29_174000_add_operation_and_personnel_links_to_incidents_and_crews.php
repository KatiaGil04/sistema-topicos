<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('operation_crews', 'personnel_id')) {
            Schema::table('operation_crews', function (Blueprint $table) {
                $table->foreignId('personnel_id')->nullable()->after('operation_id')->constrained('personnels')->nullOnDelete();
            });
        }

        Schema::table('incidents', function (Blueprint $table) {
            if (! Schema::hasColumn('incidents', 'operation_id')) {
                $table->foreignId('operation_id')->nullable()->after('incident_type_id')->constrained('operations')->nullOnDelete();
            }
            if (! Schema::hasColumn('incidents', 'zone_id')) {
                $table->foreignId('zone_id')->nullable()->after('zone')->constrained('zones')->nullOnDelete();
            }
            if (! Schema::hasColumn('incidents', 'vehicle_id')) {
                $table->foreignId('vehicle_id')->nullable()->after('vehicle')->constrained('vehicles')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            if (Schema::hasColumn('incidents', 'operation_id')) {
                $table->dropForeign(['operation_id']);
                $table->dropColumn('operation_id');
            }
            if (Schema::hasColumn('incidents', 'zone_id')) {
                $table->dropForeign(['zone_id']);
                $table->dropColumn('zone_id');
            }
            if (Schema::hasColumn('incidents', 'vehicle_id')) {
                $table->dropForeign(['vehicle_id']);
                $table->dropColumn('vehicle_id');
            }
        });

        if (Schema::hasColumn('operation_crews', 'personnel_id')) {
            Schema::table('operation_crews', function (Blueprint $table) {
                $table->dropForeign(['personnel_id']);
                $table->dropColumn('personnel_id');
            });
        }
    }
};
