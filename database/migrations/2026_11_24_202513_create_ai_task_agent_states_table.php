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
        Schema::create('ai_task_agent_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->string('state', 32);
            $table->foreignId('comment_id')->nullable()->constrained('task_comments')->nullOnDelete();
            $table->foreignId('waiting_for_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->foreignId('answer_comment_id')->nullable()->constrained('task_comments')->nullOnDelete();
            $table->timestamps();

            $table->unique(['task_id', 'agent_id']);
            $table->index('stack_id');
            $table->index('agent_id');
            $table->index('comment_id');
            $table->index('waiting_for_user_id');
            $table->index('run_id');
            $table->index('answer_comment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_task_agent_states');
    }
};
