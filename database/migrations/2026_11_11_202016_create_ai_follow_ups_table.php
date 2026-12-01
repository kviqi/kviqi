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
        Schema::create('ai_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->timestamp('due_at');
            $table->text('note');
            $table->string('status', 16)->default('scheduled');
            $table->timestamps();

            $table->index(['agent_id', 'status', 'due_at']);
            $table->index('stack_id');
            $table->index(['agent_id', 'requested_by', 'status']);
            $table->index('requested_by');
            $table->index('task_id');
            $table->index('conversation_id');
            $table->index('run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_follow_ups');
    }
};
