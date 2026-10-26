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
        Schema::table('operations', function (Blueprint $table) {
            $table->foreignId('personnel_group_id')->nullable()->after('id')->constrained('personnel_groups')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->after('shift')->constrained('shifts')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->after('zone')->constrained('zones')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('vehicle')->constrained('vehicles')->nullOnDelete();
        });

        Schema::table('operation_substitutions', function (Blueprint $table) {
            $table->text('description')->nullable()->after('reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operation_substitutions', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('operations', function (Blueprint $table) {
            $table->dropForeign(['personnel_group_id']);
            $table->dropForeign(['shift_id']);
            $table->dropForeign(['zone_id']);
            $table->dropForeign(['vehicle_id']);
            $table->dropColumn(['personnel_group_id', 'shift_id', 'zone_id', 'vehicle_id']);
        });
    }
};
