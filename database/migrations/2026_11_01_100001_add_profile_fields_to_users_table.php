<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos del usuario que pide el Avance 07. Son nulos para no romper los usuarios
     * que ya existen ni el registro de Jetstream; el formulario de Usuarios los exige.
     * "name" se mantiene como los nombres del usuario. Sin licencia: según la clase, los
     * usuarios solo usan la plataforma web (la licencia es del personal conductor).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('last_name', 100)->nullable()->after('name');
            $table->string('dni', 8)->nullable()->unique()->after('last_name');
            $table->date('birth_date')->nullable()->after('dni');
            $table->string('phone', 15)->nullable()->after('email');
            $table->string('address', 255)->nullable()->after('phone');
            $table->foreignId('user_type_id')->nullable()->after('address')->constrained('user_types')->nullOnDelete();
            $table->tinyInteger('status')->default(1)->after('user_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_type_id');
            $table->dropUnique(['dni']);
            $table->dropColumn(['last_name', 'dni', 'birth_date', 'phone', 'address', 'status']);
        });
    }
};
