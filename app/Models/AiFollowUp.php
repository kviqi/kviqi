<?php

namespace App\Models;

use App\Enums\AgentFollowUpStatus;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiFollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something an agent asked to come back to later. When its runtime syncs after
 * `due_at`, the server queues one run for it.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $agent_id
 * @property int $requested_by
 * @property int|null $task_id
 * @property int|null $conversation_id
 * @property int|null $run_id
 * @property Carbon $due_at
 * @property string $note
 * @property AgentFollowUpStatus $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiFollowUp extends Model
{
    /** @use HasFactory<AiFollowUpFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'status' => AgentFollowUpStatus::class,
        ];
    }

    /**
     * The person whose run scheduled it. The follow-up runs for them and answers them.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
