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
        if (! Schema::hasTable('change_reasons')) {
            Schema::create('change_reasons', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('operation_substitutions', 'change_reason_id')) {
            Schema::table('operation_substitutions', function (Blueprint $table) {
                $table->foreignId('change_reason_id')->nullable()->after('operation_id')->constrained('change_reasons')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('operation_substitutions', 'change_reason_id')) {
            Schema::table('operation_substitutions', function (Blueprint $table) {
                $table->dropForeign(['change_reason_id']);
                $table->dropColumn('change_reason_id');
            });
        }

        Schema::dropIfExists('change_reasons');
    }
};
