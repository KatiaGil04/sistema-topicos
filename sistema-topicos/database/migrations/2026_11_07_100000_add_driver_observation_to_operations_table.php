<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación que el conductor escribe desde la app móvil al finalizar el recorrido (Avance 08).
 * Va en su propia columna para no pisar `notes`, que usa el módulo de Programaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('operations', 'driver_observation')) {
            Schema::table('operations', function (Blueprint $table) {
                $table->text('driver_observation')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('operations', 'driver_observation')) {
            Schema::table('operations', function (Blueprint $table) {
                $table->dropColumn('driver_observation');
            });
        }
    }
};
