<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Provincia y departamento como texto: el sistema solo trabaja con distritos de Chiclayo.
            $table->string('province', 100);
            $table->string('department', 100);
            $table->timestamps();

            $table->unique(['name', 'province']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
