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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_group_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('driver_id')->constrained('personnels')->restrictOnDelete();
            $table->foreignId('assistant_one_id')->constrained('personnels')->restrictOnDelete();
            $table->foreignId('assistant_two_id')->nullable()->constrained('personnels')->restrictOnDelete();
            $table->json('weekdays');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('PROGRAMADA');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
