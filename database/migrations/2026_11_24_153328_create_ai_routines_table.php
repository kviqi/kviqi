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
        Schema::create('ai_routines', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('container_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('instructions');
            $table->json('skill_names');
            $table->json('schedule');
            $table->json('permissions');
            $table->json('delivery');
            $table->string('status', 16)->default('active');
            $table->string('paused_reason')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->foreignId('last_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->unsignedInteger('failure_count')->default(0);
            $table->foreignId('created_by_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'next_run_at']);
            $table->index(['agent_id', 'status', 'next_run_at']);
            $table->index(['stack_id', 'status']);
            $table->index(['owner_user_id', 'status']);
            $table->index('container_id');
            $table->index('last_run_id');
            $table->index('created_by_run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_routines');
    }
};
