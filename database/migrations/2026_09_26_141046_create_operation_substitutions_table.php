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
        Schema::create('operation_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_id')->constrained('operations')->cascadeOnDelete();
            $table->string('type', 20); // personal o vehiculo
            $table->string('outgoing_resource', 150);
            $table->string('incoming_resource', 150);
            $table->text('reason');
            $table->string('authorized_by', 150)->nullable();
            $table->timestamp('substituted_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operation_substitutions');
    }
};
