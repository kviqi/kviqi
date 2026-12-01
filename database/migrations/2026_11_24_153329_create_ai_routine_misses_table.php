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
        Schema::create('ai_routine_misses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_id')->constrained('ai_routines')->cascadeOnDelete();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->string('reason', 32)->default('machine_off');
            $table->timestamp('created_at')->nullable();

            $table->index(['routine_id', 'due_at']);
            $table->index('stack_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_routine_misses');
    }
};
