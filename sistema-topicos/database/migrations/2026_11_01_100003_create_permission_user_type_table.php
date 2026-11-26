<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_user_type', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_type_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'user_type_id']);
        });

        if (Schema::hasColumn('users', 'license')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('license');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_user_type');
    }
};
