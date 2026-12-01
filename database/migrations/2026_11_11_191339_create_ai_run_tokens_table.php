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
        Schema::create('ai_run_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('ai_run_attempts')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->json('tools');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('attempt_id');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_run_tokens');
    }
};
