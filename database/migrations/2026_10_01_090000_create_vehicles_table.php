<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->index();
            $table->foreignId('type_id')->constrained('vehicletypes')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('model_id')->constrained('brandmodels')->restrictOnDelete();
            $table->foreignId('color_id')->constrained('vehiclecolors')->restrictOnDelete();
            $table->string('name', 100);
            // Formatos que exige la guía: XXXXXX, XX-XXXX o XXX-XXX.
            $table->string('plate', 10)->index();
            $table->unsignedSmallInteger('year');
            $table->decimal('load_capacity', 8, 2);
            $table->decimal('fuel_capacity_l', 8, 2);
            $table->decimal('compaction_capacity_tn', 8, 2);
            $table->unsignedSmallInteger('occupant_capacity');
            $table->text('description')->nullable();
            // 1 = activo, 0 = inactivo (baja lógica).
            $table->unsignedTinyInteger('status')->default(1)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
