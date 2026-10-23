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
        Schema::table('personnel_types', function (Blueprint $table) {
            // 1: protegido (no se puede editar, desactivar ni eliminar desde la aplicación).
            $table->boolean('is_protected')->default(false)->after('status');
        });

        DB::table('personnel_types')
            ->whereIn('name', ['Conductor', 'Ayudante'])
            ->update(['is_protected' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personnel_types', function (Blueprint $table) {
            $table->dropColumn('is_protected');
        });
    }
};
