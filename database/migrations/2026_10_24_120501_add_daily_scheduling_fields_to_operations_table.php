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
            if (! Schema::hasColumn('operations', 'personnel_group_id')) {
                $table->foreignId('personnel_group_id')->nullable()->constrained()->restrictOnDelete();
            }
            if (! Schema::hasColumn('operations', 'driver_id')) {
                $table->foreignId('driver_id')->nullable()->constrained('personnels')->nullOnDelete();
            }
            if (! Schema::hasColumn('operations', 'assistant_one_id')) {
                $table->foreignId('assistant_one_id')->nullable()->constrained('personnels')->nullOnDelete();
            }
            if (! Schema::hasColumn('operations', 'assistant_two_id')) {
                $table->foreignId('assistant_two_id')->nullable()->constrained('personnels')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            foreach (['assistant_two_id', 'assistant_one_id', 'driver_id', 'personnel_group_id'] as $column) {
                if (Schema::hasColumn('operations', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });
    }
};
