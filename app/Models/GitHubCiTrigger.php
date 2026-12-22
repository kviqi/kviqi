<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\GitHubCiTriggerFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Starts an agent run on a new bug task when a GitHub Actions workflow fails on a configured
 * branch (such as `main`).
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $repository_id
 * @property int $container_id
 * @property int $agent_id
 * @property int|null $created_by
 * @property string $branch
 * @property string|null $workflow_name
 * @property string $workflow_name_normalized empty string matches any workflow on the branch
 * @property int $max_runs_per_hour
 * @property bool $enabled
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('github_ci_triggers')]
#[Unguarded]
#[UseFactory(GitHubCiTriggerFactory::class)]
class GitHubCiTrigger extends Model
{
    /** @use HasFactory<GitHubCiTriggerFactory> */
    use BelongsToStack, HasFactory;

    public const int DEFAULT_MAX_RUNS_PER_HOUR = 5;

    public const int MAX_RUNS_PER_HOUR_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_runs_per_hour' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * Normalize an optional workflow name for case-insensitive matching and uniqueness.
     * Blank or null maps to the empty string, which matches any workflow on the branch.
     */
    public static function normalizeWorkflowName(?string $workflowName): string
    {
        return $workflowName === null ? '' : mb_strtolower(trim($workflowName));
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<AiRepository, $this>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(AiRepository::class, 'repository_id');
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class)->withTrashed();
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id')->withTrashed();
    }

    /**
     * The person who configured this trigger, on whose behalf triggered runs start.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<GitHubCiTriggerEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(GitHubCiTriggerEvent::class, 'trigger_id');
    }
}
