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
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->date('date');
            $table->string('shift', 50);
            $table->string('zone', 100);
            $table->string('route_name', 150);
            $table->string('vehicle', 100);
            $table->string('vehicle_status', 30)->default('disponible');
            $table->string('status', 25)->default('PROGRAMADA');
            $table->string('scheduled_start_time', 10)->nullable();
            $table->string('scheduled_end_time', 10)->nullable();
            $table->timestamp('real_start_time')->nullable();
            $table->timestamp('real_end_time')->nullable();
            $table->integer('compacted_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
