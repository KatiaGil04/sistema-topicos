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
        Schema::table('operation_substitutions', function (Blueprint $table) {
            if (! Schema::hasColumn('operation_substitutions', 'previous_date')) {
                $table->date('previous_date')->nullable()->after('type');
            }
            if (! Schema::hasColumn('operation_substitutions', 'new_date')) {
                $table->date('new_date')->nullable()->after('previous_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operation_substitutions', function (Blueprint $table) {
            foreach (['new_date', 'previous_date'] as $column) {
                if (Schema::hasColumn('operation_substitutions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
