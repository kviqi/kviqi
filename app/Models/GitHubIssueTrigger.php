<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\GitHubIssueTriggerFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Starts an agent run when a GitHub issue on a repository receives a configured label.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $repository_id
 * @property int $container_id
 * @property int $agent_id
 * @property int|null $created_by
 * @property string $label
 * @property string $label_normalized
 * @property int $max_runs_per_hour
 * @property bool $enabled
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('github_issue_triggers')]
#[Unguarded]
#[UseFactory(GitHubIssueTriggerFactory::class)]
class GitHubIssueTrigger extends Model
{
    /** @use HasFactory<GitHubIssueTriggerFactory> */
    use BelongsToStack, HasFactory;

    public const int DEFAULT_MAX_RUNS_PER_HOUR = 10;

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
     * Normalize a GitHub label for case-insensitive matching and uniqueness.
     */
    public static function normalizeLabel(string $label): string
    {
        return mb_strtolower(trim($label));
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
     * @return HasMany<GitHubIssueTriggerEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(GitHubIssueTriggerEvent::class, 'trigger_id');
    }
}
