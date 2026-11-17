<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sector_id')->constrained('sectors')->restrictOnDelete();
            $table->string('name', 100)->index();
            // Vértices del polígono como [[lat, lng], ...], en el orden en que se dibujaron.
            $table->json('coordinates');
            // Se calcula a partir de coordinates al guardar (ver Zone::booted), nunca se escribe a mano.
            $table->decimal('area_m2', 14, 2)->default(0);
            $table->text('description')->nullable();
            // 1 = activo, 0 = inactivo (baja lógica).
            $table->unsignedTinyInteger('status')->default(1)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
