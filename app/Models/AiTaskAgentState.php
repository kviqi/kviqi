<?php

namespace App\Models;

use App\Enums\TaskAgentState;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiTaskAgentStateFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where one agent is with one task between runs: waiting for an answer to the question it asked
 * in `comment_id`, or planning the task with its plan in `comment_id` (null until the first
 * planning run posts it), from the person who started its run. One per agent and task.
 *
 * @property int $id
 * @property int $stack_id
 * @property int $task_id
 * @property int $agent_id
 * @property TaskAgentState $state
 * @property int|null $comment_id
 * @property int|null $waiting_for_user_id
 * @property int|null $run_id the agent's latest run on it: the one that asked, or the latest planning run
 * @property int|null $answer_comment_id a comment for the agent that came while that run was still going
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiTaskAgentState extends Model
{
    /** @use HasFactory<AiTaskAgentStateFactory> */
    use BelongsToStack, HasFactory;

    /**
     * The run's agent now waits on the task in this state for this person, with this comment,
     * replacing where it was with the task before. A comment held for it is forgotten.
     */
    public static function waitOn(AiRun $run, TaskAgentState $state, ?int $commentId, ?int $waitingForUserId): void
    {
        self::query()->withoutGlobalScope('stack')->upsert([[
            'task_id' => $run->task_id,
            'agent_id' => $run->agent_id,
            'stack_id' => $run->stack_id,
            'state' => $state->value,
            'comment_id' => $commentId,
            'waiting_for_user_id' => $waitingForUserId,
            'run_id' => $run->id,
            'answer_comment_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['task_id', 'agent_id'], ['stack_id', 'state', 'comment_id', 'waiting_for_user_id', 'run_id', 'answer_comment_id', 'updated_at']);
    }

    /**
     * Whether the agent's latest run on the task (`run_id`) is still queued or running.
     */
    public function hasActiveRun(): bool
    {
        return $this->run_id !== null && AiRun::query()->withoutGlobalScope('stack')->whereKey($this->run_id)->active()->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => TaskAgentState::class,
        ];
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id')->withTrashed();
    }

    /**
     * @return BelongsTo<TaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'comment_id');
    }

    /**
     * The person's answer, when it came while the asking run was still going.
     *
     * @return BelongsTo<TaskComment, $this>
     */
    public function answer(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'answer_comment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function waitingFor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiting_for_user_id');
    }
}
