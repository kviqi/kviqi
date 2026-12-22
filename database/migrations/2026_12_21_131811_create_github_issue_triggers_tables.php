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
        Schema::table('ai_repositories', function (Blueprint $table): void {
            $table->text('webhook_secret')->nullable()->after('test_commands');
        });

        Schema::create('github_issue_triggers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repository_id')->constrained('ai_repositories')->cascadeOnDelete();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label', 100);
            $table->string('label_normalized', 100);
            $table->unsignedSmallInteger('max_runs_per_hour')->default(10);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['repository_id', 'label_normalized']);
            $table->index('stack_id');
            $table->index('repository_id');
            $table->index('container_id');
            $table->index('agent_id');
            $table->index('created_by');
        });

        Schema::create('github_issue_trigger_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trigger_id')->constrained('github_issue_triggers')->cascadeOnDelete();
            $table->foreignId('repository_id')->constrained('ai_repositories')->cascadeOnDelete();
            $table->string('github_delivery_id', 100)->nullable();
            $table->unsignedBigInteger('github_issue_id');
            $table->unsignedInteger('github_issue_number');
            $table->string('github_issue_url', 500);
            $table->string('github_issue_title', 255);
            $table->string('label', 100);
            $table->string('outcome', 40);
            $table->string('dedupe_key', 120)->nullable()->unique();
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
        Schema::dropIfExists('github_issue_trigger_events');
        Schema::dropIfExists('github_issue_triggers');

        Schema::table('ai_repositories', function (Blueprint $table): void {
            $table->dropColumn('webhook_secret');
        });
    }
};
