<?php

use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * An agent's run no longer gives the person who started it a todo: its result is on the task's
     * row in their For you inbox. Mark only the todos created automatically by the old run-result
     * flow done (non-routine, non-successful-planning runs whose todo was linked to the run's
     * notification or kept the automatic "<Agent> on: <Task>" title), leaving user-created todos
     * untouched.
     */
    public function up(): void
    {
        DB::table('todos')
            ->whereNull('completed_at')
            ->whereExists(fn ($runs) => $runs
                ->from('ai_runs')
                ->whereColumn('ai_runs.result_comment_id', 'todos.task_comment_id')
                ->whereColumn('ai_runs.requested_by', 'todos.user_id')
                ->whereNull('ai_runs.routine_id')
                ->where(fn ($query) => $query
                    ->where('ai_runs.purpose', '!=', AgentRunPurpose::Plan->value)
                    ->orWhere('ai_runs.status', '!=', AgentRunStatus::Succeeded->value)))
            ->where(fn ($query) => $query
                ->whereExists(fn ($notifications) => $notifications
                    ->from('notifications')
                    ->whereColumn('notifications.todo_id', 'todos.id'))
                ->orWhere('todos.title', 'like', '% on: %'))
            ->update(['completed_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
