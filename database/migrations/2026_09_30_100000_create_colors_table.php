<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiclecolors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            // Código RGB en formato hexadecimal, p. ej. #104CAD (lo pide la guía del docente).
            $table->string('rgb_code', 7);
            $table->text('description')->nullable();
            // 1 = activo, 0 = inactivo (baja lógica).
            $table->unsignedTinyInteger('status')->default(1)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiclecolors');
    }
};
