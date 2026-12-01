<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('runtime_id')->nullable()->constrained('ai_runtimes')->nullOnDelete();
            $table->foreignId('parent_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->string('status', 32)->default('queued');
            $table->text('prompt');
            $table->json('agent_snapshot');
            $table->json('context_snapshot')->nullable();
            // Constrained in Phase 2, when ai_repositories is added.
            $table->unsignedBigInteger('repository_id')->nullable();
            $table->string('provider_session_id')->nullable();
            $table->string('workspace_key')->nullable();
            $table->decimal('budget_usd', 10, 4)->nullable();
            $table->json('usage')->nullable();
            $table->text('summary')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->timestamps();

            $table->index(['stack_id', 'status']);
            $table->index(['runtime_id', 'status']);
            $table->index('task_id');
            $table->index('agent_id');
            $table->index('requested_by');
            $table->index('parent_run_id');
        });

        Schema::create('ai_run_attempts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->foreignId('run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->foreignId('runtime_id')->constrained('ai_runtimes')->restrictOnDelete();
            $table->unsignedInteger('lease_generation')->default(1);
            $table->timestamp('lease_expires_at')->nullable();
            $table->string('status', 32);
            $table->unsignedBigInteger('last_seq')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('stack_id');
            $table->index('run_id');
            $table->index('runtime_id');
        });

        DB::statement('CREATE UNIQUE INDEX ai_run_attempts_one_live_per_run_unique ON ai_run_attempts (run_id) WHERE finished_at IS NULL');

        Schema::create('ai_run_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->foreignId('run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->foreignId('attempt_id')->constrained('ai_run_attempts')->cascadeOnDelete();
            $table->unsignedBigInteger('seq');
            $table->string('type', 64);
            $table->json('payload');
            $table->timestamp('created_at')->nullable();

            $table->unique(['attempt_id', 'seq']);
            $table->index('stack_id');
            $table->index('run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_run_events');
        Schema::dropIfExists('ai_run_attempts');
        Schema::dropIfExists('ai_runs');
    }
};
