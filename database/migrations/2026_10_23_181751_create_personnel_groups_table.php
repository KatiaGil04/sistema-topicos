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
        Schema::create('personnel_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('zone', 100);
            $table->string('shift', 50);
            $table->string('route_name', 150);
            $table->string('vehicle', 100);
            $table->foreignId('driver_id')->constrained('personnels')->restrictOnDelete();
            $table->foreignId('assistant_one_id')->constrained('personnels')->restrictOnDelete();
            $table->foreignId('assistant_two_id')->nullable()->constrained('personnels')->restrictOnDelete();
            $table->json('weekdays');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personnel_groups');
    }
};
