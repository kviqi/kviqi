<?php

namespace App\Actions\Standup\Helpers;

use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CollectStandupActivity
{
    public const int MAX_EVENTS = 150;

    public const int MAX_COMMENTS = 50;

    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * Gather the user's task activity since the last standup window: the newest
     * events and comments, oldest first. Only tasks the user can still see count, so a
     * guest, or someone taken off a project, isn't told about tasks they can't open.
     *
     * @return array{
     *     since: string,
     *     event_count: int,
     *     comment_count: int,
     *     events: list<array<string, mixed>>,
     *     comments: list<array<string, mixed>>
     * }
     */
    public function handle(User $user, CarbonInterface $since): array
    {
        $events = $this->activityEvents($user, $since);
        $comments = $this->comments($user, $since);

        return [
            'since' => $since->toIso8601String(),
            'event_count' => $events->count(),
            'comment_count' => $comments->count(),
            'events' => $events->all(),
            'comments' => $comments->all(),
        ];
    }

    public function isEmpty(array $activity): bool
    {
        return $activity['event_count'] === 0 && $activity['comment_count'] === 0;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function activityEvents(User $user, CarbonInterface $since): Collection
    {
        return TaskActivityLog::query()
            ->with([
                'task:id,public_id,title,container_id',
                'task.container:id,name,stack_id',
                'fromContainer:id,name',
                'toContainer:id,name',
            ])
            ->where('created_at', '>=', $since)
            ->where(function ($query) use ($user): void {
                $query
                    ->where('user_id', $user->id)
                    ->orWhereHas(
                        'task.assignees',
                        fn ($assigneeQuery) => $assigneeQuery->where('users.id', $user->id),
                    );
            })
            ->whereHas('task', fn ($taskQuery) => $this->visibleTasks($taskQuery, $user))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_EVENTS)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (TaskActivityLog $log): array => [
                'at' => $log->created_at?->toIso8601String(),
                'event' => $log->event->value,
                'actor_is_user' => (int) $log->user_id === (int) $user->id,
                'task_public_id' => $log->task?->public_id,
                'task_title' => $log->task?->title,
                'container' => $log->task?->container?->name,
                'from_status' => $log->from_status_name,
                'to_status' => $log->to_status_name,
                'from_container' => $log->fromContainer?->name,
                'to_container' => $log->toContainer?->name,
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function comments(User $user, CarbonInterface $since): Collection
    {
        return TaskComment::query()
            ->with(['task:id,public_id,title,container_id', 'task.container:id,name,stack_id'])
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $since)
            ->whereHas('task', fn ($taskQuery) => $this->visibleTasks($taskQuery, $user))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_COMMENTS)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (TaskComment $comment): array => [
                'at' => $comment->created_at->toIso8601String(),
                'task_public_id' => $comment->task?->public_id,
                'task_title' => $comment->task?->title,
                'container' => $comment->task?->container?->name,
                'body' => Str::limit($comment->body, 280),
            ]);
    }

    /**
     * Tasks in the user's own stack that they can still see. A platform admin sees every
     * stack, so their standup is kept to their own.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private function visibleTasks(Builder $query, User $user): Builder
    {
        return $this->applyVisibleTasksScope->handle($query, $user)
            ->when($user->is_admin, fn (Builder $builder) => $builder->whereHas(
                'container',
                fn ($containerQuery) => $containerQuery->where('stack_id', $user->stack_id),
            ));
    }
}
