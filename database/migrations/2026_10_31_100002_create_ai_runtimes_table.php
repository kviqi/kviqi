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
        Schema::create('ai_runtimes', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->json('capabilities')->nullable();
            $table->unsignedInteger('protocol_version')->nullable();
            $table->string('daemon_version', 32)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index('stack_id');
            $table->index('owner_user_id');
        });

        Schema::create('ai_runtime_pairings', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            // Pairing starts on a public endpoint, so the stack is unknown until a person approves it.
            $table->foreignId('stack_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('device_code_hash', 64)->unique();
            $table->string('user_code', 16)->unique();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('runtime_id')->nullable()->constrained('ai_runtimes')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('stack_id');
            $table->index('approved_by');
            $table->index('runtime_id');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_runtime_pairings');
        Schema::dropIfExists('ai_runtimes');
    }
};
