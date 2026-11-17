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
        Schema::create('vacations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->restrictOnDelete();
            $table->unsignedSmallInteger('days_requested');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('status')->default(0)->index(); // 0: Pendiente, 1: Aprobada, 2: Rechazada
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['personnel_id', 'start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacations');
    }
};
