<?php

namespace App\Models;

use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use Database\Factories\TaskPullRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A GitHub pull request attached to a task. Its status is copied from GitHub when it is refreshed.
 *
 * @property int $id
 * @property string $public_id
 * @property int $task_id
 * @property int|null $repository_id
 * @property string $url
 * @property string $owner
 * @property string $repo
 * @property int $number
 * @property string|null $title
 * @property PullRequestState|null $state
 * @property PullRequestReviewDecision|null $review_decision
 * @property PullRequestChecksState|null $checks_state
 * @property string|null $head_branch
 * @property string|null $author_login
 * @property Carbon|null $last_synced_at
 * @property int|null $attached_by
 * @property int|null $run_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class TaskPullRequest extends Model
{
    /** @use HasFactory<TaskPullRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'state' => PullRequestState::class,
            'review_decision' => PullRequestReviewDecision::class,
            'checks_state' => PullRequestChecksState::class,
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * The rows for one GitHub pull request. GitHub owner and repository names are case-insensitive.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForPullRequest(Builder $query, string $owner, string $repo, int $number): Builder
    {
        return $query
            ->where('number', $number)
            ->whereRaw('lower(owner) = ?', [mb_strtolower($owner)])
            ->whereRaw('lower(repo) = ?', [mb_strtolower($repo)]);
    }

    /**
     * Pull requests that are not closed or merged. One whose status is unknown counts.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeReviewable(Builder $query): Builder
    {
        return $query->where(fn (Builder $state) => $state
            ->whereNull('state')
            ->orWhereNotIn('state', [PullRequestState::Closed, PullRequestState::Merged]));
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The stack repository this pull request belongs to, when it is one of the stack's.
     *
     * @return BelongsTo<AiRepository, $this>
     */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(AiRepository::class, 'repository_id');
    }

    /**
     * The person or agent user who attached it.
     *
     * @return BelongsTo<User, $this>
     */
    public function attacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attached_by');
    }
}
