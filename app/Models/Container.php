<?php

namespace App\Models;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Enums\ContainerType;
use App\Enums\ContainerView;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Enums\StatusType;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\ContainerFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property int $stack_id
 * @property string $public_id
 * @property ContainerType $type
 * @property string $name
 * @property string|null $description
 * @property ContainerVisibility $visibility
 * @property bool $show_description
 * @property bool $show_done_by_default
 * @property ContainerView $default_view
 * @property int $status_set_id
 * @property int|null $sprint_series_id
 * @property string|null $sprint_series_role
 * @property int|null $series_sequence
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class Container extends Model
{
    /** @use HasFactory<ContainerFactory> */
    use BelongsToStack, HasFactory, Searchable, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'default_view' => 'list',
        'visibility' => 'invited',
        'show_description' => false,
        'show_done_by_default' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ContainerType::class,
            'visibility' => ContainerVisibility::class,
            'show_description' => 'boolean',
            'show_done_by_default' => 'boolean',
            'default_view' => ContainerView::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Scout database engine columns (ILIKE; see Task::toSearchableArray).
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['public_id'])]
    public function toSearchableArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'name' => $this->name,
            'description' => $this->description,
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
     * Resolve a container by public id, scoped to the authenticated user's stack and membership.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        if ($user->is_admin) {
            $container = static::withoutGlobalScope('stack')
                ->where('public_id', $value)
                ->first();

            return $container instanceof static ? $container : null;
        }

        $query = static::where('public_id', $value)
            ->where('stack_id', $user->stack_id);

        if ($user->isStackAdmin()) {
            $container = $query->first();

            return $container instanceof static ? $container : null;
        }

        $container = $query->first();

        if (! $container instanceof static) {
            return null;
        }

        return app(ContainerViewer::class)->allows($user, $container) ? $container : null;
    }

    /**
     * Whether this sprint container has ended (sprint type only).
     */
    public function hasEnded(): bool
    {
        if ($this->type !== ContainerType::Sprint) {
            return false;
        }

        if ($this->end_date === null) {
            return false;
        }

        return $this->end_date->startOfDay()->lt(now()->startOfDay());
    }

    public function isSeriesBacklog(): bool
    {
        return $this->sprint_series_id !== null && $this->sprint_series_role === 'backlog';
    }

    /**
     * The sprint series this container belongs to, if any.
     *
     * @return BelongsTo<SprintSeries, $this>
     */
    public function sprintSeries(): BelongsTo
    {
        return $this->belongsTo(SprintSeries::class);
    }

    /**
     * The status set used by this container.
     *
     * @return BelongsTo<StatusSet, $this>
     */
    public function statusSet(): BelongsTo
    {
        return $this->belongsTo(StatusSet::class);
    }

    /**
     * Users assigned to this container.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Tasks inside this container (including soft-deleted).
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Counts for `withCount()` / `loadCount()` that make up the container's
     * active tasks, as its list shows them by default: top-level tasks whose
     * main container this is (`open_tasks_count`) plus tasks placed here as
     * well (`open_placements_count`), each not in a done status here.
     *
     * @return array<string, \Closure(Builder<covariant Model>): Builder<covariant Model>>
     */
    public static function openTaskCounts(): array
    {
        $notDone = fn (Builder $status): Builder => $status->where('type', '!=', StatusType::Done->value);

        return [
            'tasks as open_tasks_count' => fn (Builder $tasks): Builder => $tasks
                ->whereNull('parent_task_id')
                ->whereHas('status', $notDone),
            'taskContainerPlacements as open_placements_count' => fn (Builder $placements): Builder => $placements
                ->whereHas('task')
                ->whereHas('status', $notDone),
        ];
    }

    /**
     * Secondary task placements inside this container.
     *
     * @return HasMany<TaskContainerPlacement, $this>
     */
    public function taskContainerPlacements(): HasMany
    {
        return $this->hasMany(TaskContainerPlacement::class);
    }

    /**
     * The link to the repository agents may work on for this container's tasks.
     *
     * @return HasOne<ContainerRepository, $this>
     */
    public function repositoryLink(): HasOne
    {
        return $this->hasOne(ContainerRepository::class);
    }

    /**
     * How each agent works this container's board: the lanes it listens on and moves tasks into.
     *
     * @return HasMany<AgentLaneRule, $this>
     */
    public function agentLaneRules(): HasMany
    {
        return $this->hasMany(AgentLaneRule::class);
    }

    /**
     * The channel shown on the project's Chat tab.
     *
     * @return HasOne<Conversation, $this>
     */
    public function channel(): HasOne
    {
        return $this->hasOne(Conversation::class)->where('kind', ConversationKind::Channel);
    }

    /**
     * Shared saved views for this container, in display order.
     *
     * @return HasMany<ContainerSavedView, $this>
     */
    public function savedViews(): HasMany
    {
        return $this->hasMany(ContainerSavedView::class)->orderBy('sort_order')->orderBy('id');
    }
}
