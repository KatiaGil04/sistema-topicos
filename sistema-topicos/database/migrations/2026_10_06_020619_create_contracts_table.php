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
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->foreignId('contract_type_id')->constrained('contract_types')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable(); // Opcional, obligatorio si el tipo es temporal
            $table->decimal('salary', 10, 2);
            $table->string('trial_period')->nullable(); // Período de prueba opcional (ej. "3 meses")
            $table->unsignedTinyInteger('status')->default(1)->index(); // 1: Activo, 0: Finalizado/Inactivo
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
