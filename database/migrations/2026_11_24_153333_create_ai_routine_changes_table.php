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
        Schema::create('ai_routine_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_id')->constrained('ai_routines')->cascadeOnDelete();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('change', 32);
            $table->json('details')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['routine_id', 'id']);
            $table->index('stack_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_routine_changes');
    }
};
