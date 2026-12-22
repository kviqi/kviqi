<?php

namespace App\Models;

use App\Enums\GitHubIssueTriggerOutcome;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\GitHubIssueTriggerEventFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit and deduplication log entry for a GitHub issue label trigger delivery.
 * Only `Started` events carry a non-null `dedupe_key` (`{trigger_id}:{github_issue_id}`),
 * enforcing at most one started run per issue while recording skipped deliveries.
 *
 * @property int $id
 * @property int $stack_id
 * @property int $trigger_id
 * @property int $repository_id
 * @property string|null $github_delivery_id
 * @property int $github_issue_id
 * @property int $github_issue_number
 * @property string $github_issue_url
 * @property string $github_issue_title
 * @property string $label
 * @property GitHubIssueTriggerOutcome $outcome
 * @property string|null $dedupe_key
 * @property int|null $task_id
 * @property int|null $run_id
 * @property string|null $reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('github_issue_trigger_events')]
#[Unguarded]
#[UseFactory(GitHubIssueTriggerEventFactory::class)]
class GitHubIssueTriggerEvent extends Model
{
    /** @use HasFactory<GitHubIssueTriggerEventFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_issue_id' => 'integer',
            'github_issue_number' => 'integer',
            'outcome' => GitHubIssueTriggerOutcome::class,
        ];
    }

    /**
     * Unique key claiming the one run allowed for an issue on a trigger.
     */
    public static function dedupeKey(int $triggerId, int $issueId): string
    {
        return "{$triggerId}:{$issueId}";
    }

    /**
     * @return BelongsTo<GitHubIssueTrigger, $this>
     */
    public function trigger(): BelongsTo
    {
        return $this->belongsTo(GitHubIssueTrigger::class, 'trigger_id');
    }

    /**
     * @return BelongsTo<AiRepository, $this>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(AiRepository::class, 'repository_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    /**
     * @return BelongsTo<AiRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'run_id');
    }
}
