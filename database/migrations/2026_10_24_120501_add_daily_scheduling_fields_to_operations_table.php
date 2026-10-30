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
        Schema::table('operations', function (Blueprint $table) {
            $table->foreignId('personnel_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->foreignId('assistant_one_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->foreignId('assistant_two_id')->nullable()->constrained('personnels')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assistant_two_id');
            $table->dropConstrainedForeignId('assistant_one_id');
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('personnel_group_id');
        });
    }
};
