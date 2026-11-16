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
        // Esquema unificado (versión de Hugo, Avance 04): shift/zone/vehicle como llaves foráneas,
        // assistant1_id/assistant2_id, work_days y status. La migración 2026_10_24_025218 queda
        // como respaldo y no hace nada si la tabla ya existe.
        Schema::create('personnel_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('personnels')->cascadeOnDelete();
            $table->foreignId('assistant1_id')->constrained('personnels')->cascadeOnDelete();
            $table->foreignId('assistant2_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->json('work_days');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personnel_groups');
    }
};
