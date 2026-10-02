<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brandmodels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->string('name', 100);
            // Código único para identificar el modelo (ej. "COR-2023"), lo pide la guía del docente.
            $table->string('code', 50)->index();
            $table->text('description')->nullable();
            // 1 = activo, 0 = inactivo (baja lógica).
            $table->unsignedTinyInteger('status')->default(1)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brandmodels');
    }
};
