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
        Schema::create('github_ci_triggers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repository_id')->constrained('ai_repositories')->cascadeOnDelete();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('branch', 255);
            $table->string('workflow_name', 150)->nullable();
            $table->string('workflow_name_normalized', 150)->default('');
            $table->unsignedSmallInteger('max_runs_per_hour')->default(5);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['repository_id', 'branch', 'workflow_name_normalized'], 'github_ci_triggers_repo_branch_workflow_unique');
            $table->index('stack_id');
            $table->index('repository_id');
            $table->index('container_id');
            $table->index('agent_id');
            $table->index('created_by');
        });

        Schema::create('github_ci_trigger_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trigger_id')->constrained('github_ci_triggers')->cascadeOnDelete();
            $table->foreignId('repository_id')->constrained('ai_repositories')->cascadeOnDelete();
            $table->string('github_delivery_id', 100)->nullable();
            $table->unsignedBigInteger('github_workflow_run_id');
            $table->string('workflow_name', 150);
            $table->string('branch', 255);
            $table->string('head_sha', 64);
            $table->string('html_url', 500);
            $table->string('outcome', 40);
            $table->string('dedupe_key', 140)->nullable()->unique();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index('stack_id');
            $table->index('trigger_id');
            $table->index('repository_id');
            $table->index('task_id');
            $table->index('run_id');
            $table->index(['trigger_id', 'outcome', 'created_at']);
            $table->index(['trigger_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('github_ci_trigger_events');
        Schema::dropIfExists('github_ci_triggers');
    }
};
