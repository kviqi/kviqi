<?php

namespace App\Models;

use App\Enums\AgentKind;
use App\Enums\StatusType;
use Database\Factories\AgentLaneRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * How one agent works a project's board. Every lane is the key of a status in the project's set,
 * and each is optional. An agent with no rule in a project moves a task it starts on into the
 * set's first in-progress status, unless it reviews code, and leaves it there when done.
 *
 * @property int $id
 * @property int $container_id
 * @property int $agent_id
 * @property string|null $listen_status_key the agent starts on a task that moves into this lane
 * @property bool $only_when_assigned it starts from its lane only on tasks it is assigned to
 * @property string|null $start_status_key where it moves a task when it starts on it
 * @property string|null $done_status_key where it moves a task when it is done, or a review approves
 * @property string|null $changes_status_key where a code review agent moves a task it asks changes for
 * @property string|null $waiting_status_key where it moves a task while it waits for an answer to its question
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AgentLaneRule extends Model
{
    /** @use HasFactory<AgentLaneRuleFactory> */
    use HasFactory;

    /**
     * The fields that each hold a lane, as status keys.
     */
    public const array LANE_FIELDS = ['listen_status_key', 'start_status_key', 'done_status_key', 'changes_status_key', 'waiting_status_key'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'only_when_assigned' => 'boolean',
        ];
    }

    /**
     * The rule an agent without one in the container follows: it moves a task it starts on into
     * the set's first in-progress status, unless it reviews code, and moves nothing else.
     */
    public static function defaultFor(Container $container, ?AgentKind $kind): self
    {
        return new self([
            'container_id' => $container->id,
            'only_when_assigned' => false,
            'start_status_key' => $kind === AgentKind::CodeReview ? null : $container->statusSet->statuses
                ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                ->first(fn (Status $status): bool => $status->type === StatusType::Active)
                ?->key,
        ]);
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id')->withTrashed();
    }
}
