<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedule_changes', function (Blueprint $table) {
            $table->foreignId('schedule_id')->nullable()->change();
            $table->foreignId('operation_id')->nullable()->constrained('operations')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('schedule_changes')->whereNull('schedule_id')->exists()) {
            throw new RuntimeException('No se puede revertir: hay historial de recorridos diarios sin programación antigua.');
        }

        Schema::table('schedule_changes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operation_id');
            $table->foreignId('schedule_id')->nullable(false)->change();
        });
    }
};
