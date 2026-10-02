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
            $table->foreignId('vehicle_type_id')->constrained('vehicle_types')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('vehicle_model_id')->constrained('vehicle_models')->restrictOnDelete();
            $table->foreignId('color_id')->constrained('colors')->restrictOnDelete();
            $table->string('name', 100);
            // Formatos que exige la guía: XXXXXX, XX-XXXX o XXX-XXX.
            $table->string('plate', 10)->index();
            $table->unsignedSmallInteger('year');
            $table->decimal('cargo_capacity_tn', 8, 2);
            $table->decimal('fuel_capacity_l', 8, 2);
            $table->decimal('compaction_capacity_tn', 8, 2);
            $table->unsignedSmallInteger('passenger_capacity');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
