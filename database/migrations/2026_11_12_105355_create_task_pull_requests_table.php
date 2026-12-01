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
        Schema::create('task_pull_requests', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repository_id')->nullable()->constrained('ai_repositories')->nullOnDelete();
            $table->string('url', 500);
            $table->string('owner');
            $table->string('repo');
            $table->unsignedInteger('number');
            $table->string('title', 500)->nullable();
            $table->string('state', 16)->nullable();
            $table->string('review_decision', 32)->nullable();
            $table->string('checks_state', 16)->nullable();
            $table->string('head_branch')->nullable();
            $table->string('author_login')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->foreignId('attached_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->timestamps();

            $table->unique(['task_id', 'owner', 'repo', 'number']);
            $table->index('number');
            $table->index('repository_id');
            $table->index('attached_by');
            $table->index('run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_pull_requests');
    }
};
