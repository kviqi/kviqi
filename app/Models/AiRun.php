<?php

namespace App\Models;

use App\Actions\Routine\Helpers\EmailAddresses;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\GatewayTool;
use App\Enums\PullRequestReviewDecision;
use App\Enums\RoutinePermission;
use App\Models\Concerns\BelongsToStack;
use Carbon\CarbonInterface;
use Database\Factories\AiRunFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * One piece of work requested from an agent.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $task_id
 * @property int|null $comment_id
 * @property int|null $result_comment_id the comment the run posted its result in
 * @property int|null $conversation_id
 * @property int|null $routine_id the routine that started it, if any
 * @property int|null $asked_comment_id the question it asked on its task with `ask_on_task`, and ended with
 * @property int|null $scope_container_id the one container besides stack-wide ones the run may reach and change tasks in, as a routine's scope grants it
 * @property list<string>|null $allowed_recipients who `send_email` may write to, as its routine's grant snapshots it; null for anyone
 * @property array<string, string>|null $tool_modes the run's own grant: each gateway tool's `RoutinePermission` value; null for today's grant (`GatewayTool::defaultMode()`)
 * @property int $agent_id
 * @property int|null $requested_by
 * @property int|null $runtime_id
 * @property int|null $repository_id
 * @property AgentRunStatus $status
 * @property AgentRunPurpose $purpose doing the work, or planning it before anyone writes code
 * @property string $prompt
 * @property array<string, mixed> $agent_snapshot
 * @property array<string, mixed>|null $context_snapshot
 * @property array<string, mixed>|null $usage
 * @property float|null $cost_usd
 * @property string|null $summary
 * @property PullRequestReviewDecision|null $review_verdict what a code review run decided, approved or changes requested, read from its review
 * @property string|null $pull_request_url the pull request the run opened or updated (once it is on the task), or the one it reviews
 * @property string|null $error_code
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property string|null $attempts_min_started_at loaded with `withMin('attempts', 'started_at')`
 * @property string|null $attempts_max_finished_at loaded with `withMax('attempts', 'finished_at')`
 */
#[Unguarded]
class AiRun extends Model
{
    /** @use HasFactory<AiRunFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'purpose' => 'work',
    ];

    /**
     * @var list<int>|null `attachedTaskIds()`, once read
     */
    private ?array $attachedTaskIds = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AgentRunStatus::class,
            'purpose' => AgentRunPurpose::class,
            'review_verdict' => PullRequestReviewDecision::class,
            'agent_snapshot' => 'array',
            'context_snapshot' => 'array',
            'tool_modes' => 'array',
            'allowed_recipients' => 'array',
            'usage' => 'array',
            'cost_usd' => 'float',
        ];
    }

    /**
     * The kind the agent had when the run was queued, or null for one kviqi no longer knows.
     */
    public function agentKind(): ?AgentKind
    {
        return AgentKind::tryFrom((string) ($this->agent_snapshot['kind'] ?? ''));
    }

    /**
     * What the run may do with a gateway tool: its own grant when it has one, where a tool
     * left out is off, or else the tool's default. A tool that always asks first never does it,
     * one that cannot ask first is off instead, `ask_on_task` is off unless the run may ask
     * (`mayAskOnTask()`), and a planning run only reads and comments
     * (`GatewayTool::isForPlanning()`).
     */
    public function toolMode(GatewayTool $tool): RoutinePermission
    {
        if ($this->purpose === AgentRunPurpose::Plan && ! $tool->isForPlanning()) {
            return RoutinePermission::Off;
        }

        $mode = $this->tool_modes === null
            ? $tool->defaultMode()
            : RoutinePermission::tryFrom((string) ($this->tool_modes[$tool->value] ?? '')) ?? RoutinePermission::Off;

        if ($tool === GatewayTool::AskOnTask && ! $this->mayAskOnTask()) {
            return RoutinePermission::Off;
        }

        return match (true) {
            $mode === RoutinePermission::DoIt && $tool->alwaysAsksFirst() => RoutinePermission::AskFirst,
            $mode === RoutinePermission::AskFirst && $tool->cannotAskFirst() => RoutinePermission::Off,
            default => $mode,
        };
    }

    /**
     * The addresses its grant's allowed recipients leave out (`EmailAddresses::outside()`).
     *
     * @param  list<string>  $addresses
     * @return list<string>
     */
    public function recipientsOutsideGrant(array $addresses): array
    {
        return EmailAddresses::outside($addresses, $this->allowed_recipients);
    }

    /**
     * @return HasMany<AiRoutineEmail, $this>
     */
    public function routineEmails(): HasMany
    {
        return $this->hasMany(AiRoutineEmail::class, 'run_id');
    }

    /**
     * @return HasMany<AiApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(AiApproval::class, 'run_id');
    }

    /**
     * Whether the run may ask a question on its task and stop (`ask_on_task`), by `mayAsk()`.
     */
    public function mayAskOnTask(): bool
    {
        return self::mayAsk($this->agentKind(), $this->task_id, $this->conversation_id, $this->routine_id, $this->purpose);
    }

    /**
     * A coding agent's run on a task may ask a question there and stop: not a run that answers
     * in a conversation, which can just ask there, nor a routine's run, nor a planning run, which
     * answers with its questions anyway.
     */
    public static function mayAsk(?AgentKind $kind, ?int $taskId, ?int $conversationId, ?int $routineId, AgentRunPurpose $purpose = AgentRunPurpose::Work): bool
    {
        return $kind === AgentKind::Coding && $taskId !== null && $conversationId === null && $routineId === null && $purpose === AgentRunPurpose::Work;
    }

    /**
     * Whether the run has a grant of its own, as a routine's run has.
     */
    public function hasOwnGrant(): bool
    {
        return $this->tool_modes !== null;
    }

    /**
     * The run with its routine's grant as the routine is now (what it may do with each tool, its
     * scope and its allowed recipients), not saved. A run's own copy is only kept up to date
     * while it runs (`RegrantRoutineRuns`), so approving something an ended run proposed reads
     * this. A deleted routine allows nothing. A run with no routine is returned as it is.
     */
    public function withCurrentGrant(): self
    {
        if ($this->routine_id === null) {
            return $this;
        }

        $routine = AiRoutine::query()->withoutGlobalScope('stack')->withTrashed()->find($this->routine_id);
        $run = clone $this;

        return $run->forceFill([
            'tool_modes' => $routine?->toolModes() ?? array_fill_keys(GatewayTool::values(GatewayTool::cases()), RoutinePermission::Off->value),
            'scope_container_id' => $routine?->container_id,
            'allowed_recipients' => $routine?->allowed_recipients,
        ]);
    }

    /**
     * The tasks the conversation it answers in was started about (`Conversation::attachedTasks()`),
     * which it may reach and change, with their subtasks. Deleted tasks are left out. Read once
     * per instance.
     *
     * @return list<int>
     */
    public function attachedTaskIds(): array
    {
        return $this->attachedTaskIds ??= array_values(array_map('intval', $this->conversation_id === null ? [] : Conversation::query()
            ->withoutGlobalScope('stack')
            ->find($this->conversation_id, ['id'])
            ?->attachedTasks()
            ->withoutGlobalScope('stack')
            ->pluck('tasks.id')
            ->all() ?? []));
    }

    /**
     * The container the run's conversation belongs to (a channel's project, or a chat's project,
     * sprint or list), or null when the run answers in none or in a conversation without one.
     */
    public function conversationContainerId(): ?int
    {
        if ($this->conversation_id === null) {
            return null;
        }

        $containerId = Conversation::query()
            ->withoutGlobalScope('stack')
            ->whereKey($this->conversation_id)
            ->value('container_id');

        return $containerId === null ? null : (int) $containerId;
    }

    /**
     * The containers that are the run's own: its task's main container and its other placements
     * (a deleted task gives none), the container its conversation belongs to (a channel's project,
     * or a chat's project, sprint or list), the containers holding the tasks that conversation is
     * about (`attachedTaskIds()`), and its scope.
     *
     * @param  bool  $withAttachedTasks  false to leave out the attached tasks' containers, which it
     *                                   only reads and changes tasks in
     * @return list<int>
     */
    public function ownContainerIds(bool $withAttachedTasks = true): array
    {
        $ids = [];
        $conversation = $this->conversation_id === null ? null : Conversation::query()->withoutGlobalScope('stack')->find($this->conversation_id, ['id', 'container_id']);
        $attachedTasks = $withAttachedTasks ? $conversation?->attachedTasks()->withoutGlobalScope('stack') : null;

        if ($this->task_id !== null || $attachedTasks !== null) {
            $ownTasks = Task::query()->withoutGlobalScope('stack')->where(fn (Builder $own) => $own
                ->when($this->task_id !== null, fn (Builder $task) => $task->whereKey($this->task_id))
                ->when($attachedTasks !== null, fn (Builder $attached) => $attached->orWhereIn('tasks.id', $attachedTasks->select('tasks.id'))));

            array_push($ids, ...(clone $ownTasks)->pluck('container_id'));
            array_push($ids, ...TaskContainerPlacement::query()->whereIn('task_id', $ownTasks->select('tasks.id'))->pluck('container_id'));
        }

        if ($conversation?->container_id !== null) {
            $ids[] = $conversation->container_id;
        }

        if ($this->scope_container_id !== null) {
            $ids[] = $this->scope_container_id;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Where the run may write files, not only read: a routine's run only in its scope, and any
     * other run in its own containers (`ownContainerIds()`), without those it reaches only for
     * the tasks its conversation is about. Never a stack-wide container it reaches only because
     * everyone may read it.
     *
     * @return list<int>
     */
    public function writableContainerIds(): array
    {
        if ($this->hasOwnGrant()) {
            return $this->scope_container_id === null ? [] : [(int) $this->scope_container_id];
        }

        return $this->ownContainerIds(withAttachedTasks: false);
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a run by public id. A run that answers in a conversation resolves only for its
     * requester, so the platform admin bypass in `Gate::before` cannot open a private conversation.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        $run = static::query()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->visibleTo($user)
            ->first();

        return $run instanceof static ? $run : null;
    }

    /**
     * Runs this person may know exist: every run outside a conversation, and their own
     * conversation runs. The policy still decides what they may do with them.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(fn (Builder $visible) => $visible
            ->whereNull('conversation_id')
            ->when($user !== null, fn (Builder $own) => $own->orWhere('requested_by', $user?->id)));
    }

    /**
     * Runs this person may open, by the rule of `AiRunPolicy::view()`: a run on a task they can
     * see, and their own runs that answer in a conversation or have no task. `$visibleTasks` is
     * the tasks they can see (from `ApplyVisibleTasksScope`). Platform admins, whom the policy
     * lets through, also see every stack's runs on tasks, but never other people's conversations.
     * Someone who doesn't see agent runs, a guest, sees only the runs they requested.
     *
     * @param  Builder<static>  $query
     * @param  Builder<Task>  $visibleTasks
     * @return Builder<static>
     */
    public function scopeViewableBy(Builder $query, User $user, Builder $visibleTasks): Builder
    {
        return $query
            ->when(! $user->is_admin, fn (Builder $inStack) => $inStack->where($query->qualifyColumn('stack_id'), $user->stack_id))
            ->when(
                $user->seesAgentRuns(),
                fn (Builder $runs) => $runs->where(fn (Builder $viewable) => $viewable
                    ->where(fn (Builder $onTask) => $onTask
                        ->whereNull('conversation_id')
                        ->whereIn('task_id', $visibleTasks->select('tasks.id')))
                    ->orWhere(fn (Builder $own) => $own
                        ->where('requested_by', $user->id)
                        ->where(fn (Builder $private) => $private->whereNotNull('conversation_id')->orWhereNull('task_id')))),
                fn (Builder $runs) => $runs->where('requested_by', $user->id),
            );
    }

    /**
     * Runs that are not private to a conversation, so they show to anyone who can see their task.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOutsideConversations(Builder $query): Builder
    {
        return $query->whereNull('conversation_id');
    }

    /**
     * The task's own runs: those on it that are not private to a conversation.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOfTask(Builder $query, Task $task): Builder
    {
        return $query->where('task_id', $task->id)->outsideConversations();
    }

    /**
     * Runs that have not finished yet.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [AgentRunStatus::Queued, AgentRunStatus::Running]);
    }

    /**
     * The routine that started it, even after it was deleted.
     *
     * @return BelongsTo<AiRoutine, $this>
     */
    public function routine(): BelongsTo
    {
        return $this->belongsTo(AiRoutine::class, 'routine_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id');
    }

    /**
     * The pull request on the run's task that the run opened, updated or reviews.
     */
    public function pullRequest(): ?TaskPullRequest
    {
        if ($this->task_id === null || $this->pull_request_url === null) {
            return null;
        }

        return TaskPullRequest::query()->where('task_id', $this->task_id)->where('url', $this->pull_request_url)->first();
    }

    /**
     * The person who asked for this run. Tools see only what they could see.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * The comment that tagged the agent, when a mention started the run.
     *
     * @return BelongsTo<TaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'comment_id');
    }

    /**
     * The comment the run posted its result in, once it finished on a task.
     *
     * @return BelongsTo<TaskComment, $this>
     */
    public function resultComment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'result_comment_id');
    }

    /**
     * The conversation the run answers in, when it was started from the inbox or a follow-up.
     *
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<AiRuntime, $this>
     */
    public function runtime(): BelongsTo
    {
        return $this->belongsTo(AiRuntime::class, 'runtime_id');
    }

    /**
     * @return HasMany<AiRunEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(AiRunEvent::class, 'run_id');
    }

    /**
     * @return HasMany<AiRunAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(AiRunAttempt::class, 'run_id');
    }

    /**
     * The run's latest `progress.updated` event, which may carry a percent and a line of text.
     *
     * @return HasOne<AiRunEvent, $this>
     */
    public function latestProgressEvent(): HasOne
    {
        return $this->hasOne(AiRunEvent::class, 'run_id')
            ->ofMany(['id' => 'max'], fn (Builder $events) => $events->where('type', 'progress.updated'));
    }

    /**
     * The run's latest `agent.message.completed` event, which carries the agent's answer.
     *
     * @return HasOne<AiRunEvent, $this>
     */
    public function latestMessageEvent(): HasOne
    {
        return $this->hasOne(AiRunEvent::class, 'run_id')
            ->ofMany(['id' => 'max'], fn (Builder $events) => $events->where('type', 'agent.message.completed'));
    }

    /**
     * When the run's first attempt started, or null while it waits in the queue.
     * Reads `attempts_min_started_at`, loaded with `withMin('attempts', 'started_at')`.
     */
    public function startedAt(): ?CarbonInterface
    {
        return $this->attempts_min_started_at === null ? null : Date::parse($this->attempts_min_started_at);
    }

    /**
     * When the run ended, or null while it is still going. A run cancelled before any
     * attempt started ends when it was last updated. Reads `attempts_max_finished_at`,
     * loaded with `withMax('attempts', 'finished_at')`.
     */
    public function finishedAt(): ?CarbonInterface
    {
        if (! $this->status->isTerminal()) {
            return null;
        }

        return $this->attempts_max_finished_at === null ? $this->updated_at : Date::parse($this->attempts_max_finished_at);
    }
}
