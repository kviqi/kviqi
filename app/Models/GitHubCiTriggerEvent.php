<?php

namespace App\Models;

use App\Enums\GitHubCiTriggerOutcome;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\GitHubCiTriggerEventFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit and deduplication log entry for a GitHub CI failure trigger delivery.
 * Only `Started` events carry a non-null `dedupe_key` (`{trigger_id}:{head_sha}`),
 * enforcing at most one started run per failing commit while recording skipped deliveries.
 *
 * @property int $id
 * @property int $stack_id
 * @property int $trigger_id
 * @property int $repository_id
 * @property string|null $github_delivery_id
 * @property int $github_workflow_run_id
 * @property string $workflow_name
 * @property string $branch
 * @property string $head_sha
 * @property string $html_url
 * @property GitHubCiTriggerOutcome $outcome
 * @property string|null $dedupe_key
 * @property int|null $task_id
 * @property int|null $run_id
 * @property string|null $reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('github_ci_trigger_events')]
#[Unguarded]
#[UseFactory(GitHubCiTriggerEventFactory::class)]
class GitHubCiTriggerEvent extends Model
{
    /** @use HasFactory<GitHubCiTriggerEventFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_workflow_run_id' => 'integer',
            'outcome' => GitHubCiTriggerOutcome::class,
        ];
    }

    /**
     * Unique key claiming the one run allowed for a failing commit on a trigger.
     */
    public static function dedupeKey(int $triggerId, string $headSha): string
    {
        return "{$triggerId}:".strtolower(trim($headSha));
    }

    /**
     * @return BelongsTo<GitHubCiTrigger, $this>
     */
    public function trigger(): BelongsTo
    {
        return $this->belongsTo(GitHubCiTrigger::class, 'trigger_id');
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
