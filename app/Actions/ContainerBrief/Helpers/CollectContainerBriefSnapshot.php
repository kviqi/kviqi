<?php

namespace App\Actions\ContainerBrief\Helpers;

use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\TaskContainerPlacement;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CollectContainerBriefSnapshot
{
    public const int MAX_TASKS = 120;

    /** The notice board notes the brief reads, pinned first. */
    private const int MAX_NOTES = 10;

    private const int MAX_NOTE_LENGTH = 500;

    public const int ASK_QUIET_DAYS = 2;

    /**
     * Snapshot every task on the container for the status brief.
     *
     * @return array{
     *     container: array{name: string, type: string},
     *     task_count: int,
     *     truncated: bool,
     *     tasks: list<array<string, mixed>>,
     *     notes: list<array{body: string, pinned: bool, author: string, at: string}>
     * }
     */
    public function handle(Container $container): array
    {
        $tasks = $this->tasks($container);
        $limited = $tasks->take(self::MAX_TASKS)->values();
        $comments = $this->commentsByTask($limited->pluck('id')->all());

        return [
            'container' => [
                'name' => $container->name,
                'type' => $container->type->value,
            ],
            'task_count' => $tasks->count(),
            'truncated' => $tasks->count() > self::MAX_TASKS,
            'tasks' => array_values($limited
                ->map(fn (Task $task): array => $this->present($task, $comments->get($task->id, collect())))
                ->all()),
            'notes' => $this->notes($container),
        ];
    }

    /**
     * The project's notice board, pinned notes first: what its people said
     * everyone should know.
     *
     * @return list<array{body: string, pinned: bool, author: string, at: string}>
     */
    private function notes(Container $container): array
    {
        return array_values(ProjectNote::query()
            ->with('user:id,name')
            ->where('container_id', $container->id)
            ->orderByRaw('pinned_at IS NULL')
            ->orderByDesc('pinned_at')
            ->orderByDesc('created_at')
            ->limit(self::MAX_NOTES)
            ->get()
            ->map(fn (ProjectNote $note): array => [
                'body' => Str::limit($note->body, self::MAX_NOTE_LENGTH),
                'pinned' => $note->pinned_at !== null,
                'author' => $note->user->name,
                'at' => $note->created_at->toDateString(),
            ])
            ->all());
    }

    public function isEmpty(array $snapshot): bool
    {
        return $snapshot['task_count'] === 0;
    }

    public function hasTasks(Container $container): bool
    {
        $hasMainTask = Task::query()
            ->where('container_id', $container->id)
            ->whereNull('parent_task_id')
            ->exists();

        if ($hasMainTask) {
            return true;
        }

        return TaskContainerPlacement::query()
            ->where('container_id', $container->id)
            ->whereHas('task')
            ->exists();
    }

    /**
     * @return Collection<int, Task>
     */
    private function tasks(Container $container): Collection
    {
        $main = Task::query()
            ->with(['status:id,name,type', 'assignees:id,name', 'stakeholders:id,name'])
            ->where('container_id', $container->id)
            ->whereNull('parent_task_id')
            ->orderBy('sort_order')
            ->get();

        $secondary = TaskContainerPlacement::query()
            ->with([
                'status:id,name,type',
                'task.assignees:id,name',
                'task.stakeholders:id,name',
            ])
            ->where('container_id', $container->id)
            ->orderBy('sort_order')
            ->get()
            ->map(function (TaskContainerPlacement $placement): ?Task {
                $task = $placement->task;

                if ($task === null) {
                    return null;
                }

                $task->setRelation('status', $placement->status);

                return $task;
            })
            ->filter();

        return $main
            ->concat($secondary)
            ->unique('id')
            ->values();
    }

    /**
     * @param  list<int>  $taskIds
     * @return Collection<int, Collection<int, TaskComment>>
     */
    private function commentsByTask(array $taskIds): Collection
    {
        if ($taskIds === []) {
            return collect();
        }

        return TaskComment::query()
            ->with(['user:id,name', 'mentions.mentionedUser:id,name'])
            ->whereIn('task_id', $taskIds)
            ->orderBy('id')
            ->get()
            ->groupBy('task_id');
    }

    /**
     * @param  Collection<int, TaskComment>  $comments
     * @return array<string, mixed>
     */
    private function present(Task $task, Collection $comments): array
    {
        /** @var TaskComment|null $latest */
        $latest = $comments->last();
        $ask = $this->unansweredAsk($task, $comments);

        return [
            'title' => $task->title,
            'status' => $task->status?->name,
            'status_type' => $task->status?->type->value,
            'assignees' => $task->assignees->pluck('name')->values()->all(),
            'stakeholders' => $task->stakeholders->pluck('name')->values()->all(),
            'updated_at' => $task->updated_at?->toIso8601String(),
            'last_comment_at' => $latest?->created_at?->toIso8601String(),
            'last_comment_by' => $latest?->user?->name,
            'last_comment' => $latest !== null ? Str::limit(trim($latest->body), 140) : null,
            'waiting_on' => $ask['waiting_on'] ?? null,
            'waiting_days' => $ask['waiting_days'] ?? null,
            'ask_by' => $ask['ask_by'] ?? null,
            'ask_comment' => $ask['ask_comment'] ?? null,
        ];
    }

    /**
     * An ask is a comment that mentions someone else. It is unanswered when that person has not commented since, and it is only flagged after two days.
     *
     * @param  Collection<int, TaskComment>  $comments
     * @return array{waiting_on: list<string>, waiting_days: int, ask_by: string|null, ask_comment: string}|null
     */
    private function unansweredAsk(Task $task, Collection $comments): ?array
    {
        if ($task->status === null || ! $task->status->type->countsTowardWorkload()) {
            return null;
        }

        /** @var TaskComment|null $ask */
        $ask = $comments->last(function (TaskComment $comment): bool {
            return $this->mentionedOthers($comment)->isNotEmpty();
        });

        if ($ask === null || $ask->created_at === null || $ask->created_at->gt(now()->subDays(self::ASK_QUIET_DAYS))) {
            return null;
        }

        $waiting = $this->mentionedOthers($ask)->reject(function (TaskCommentMention $mention) use ($comments, $ask): bool {
            return $comments->contains(function (TaskComment $comment) use ($mention, $ask): bool {
                return $comment->id > $ask->id && (int) $comment->user_id === (int) $mention->mentioned_user_id;
            });
        });

        if ($waiting->isEmpty()) {
            return null;
        }

        return [
            'waiting_on' => $waiting
                ->map(fn (TaskCommentMention $mention): ?string => $mention->mentionedUser?->name)
                ->filter()
                ->values()
                ->all(),
            'waiting_days' => (int) $ask->created_at->diffInDays(now()),
            'ask_by' => $ask->user?->name,
            'ask_comment' => Str::limit(trim($ask->body), 140),
        ];
    }

    /**
     * @return Collection<int, TaskCommentMention>
     */
    private function mentionedOthers(TaskComment $comment): Collection
    {
        return $comment->mentions->filter(
            fn (TaskCommentMention $mention): bool => (int) $mention->mentioned_user_id !== (int) $comment->user_id,
        )->values();
    }
}
