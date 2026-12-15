<?php

namespace App\Actions\ForYou\Helpers;

use App\Actions\Activity\Data\ActivityData;
use App\Actions\ForYou\Data\ForYouGroupData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Todo\Data\TodoCommentSummaryData;
use App\Actions\Todo\Data\TodoTaskSummaryData;
use App\Enums\ActivityKind;
use App\Enums\ForYouView;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use stdClass;

/**
 * The rows of an inbox, Later or Done list: each task the person was told about, with its lines,
 * newest change first.
 */
class LoadForYouGroups
{
    /** How many rows a list shows. */
    public const int LIMIT = 100;

    /** How many recent notification lines each row loads. */
    public const int LINES_PER_GROUP = 25;

    public function __construct(
        private readonly ForYouGroupsQuery $forYouGroupsQuery,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * @param  string|null  $project  a project's public id, to keep only tasks in it
     * @return Collection<int, ForYouGroupData>
     */
    public function handle(User $user, ForYouView $view, ?string $project = null): Collection
    {
        $groups = $this->newestGroups($user, $view, $project);

        if ($groups->isEmpty()) {
            return collect();
        }

        $taskIds = $groups->pluck('task_id')->filter()->map(fn ($id): int => (int) $id)->values();
        $loneLineIds = $groups->whereNull('task_id')->pluck('group_key');

        $ranked = $this->forYouGroupsQuery->lines($user, $view)
            ->where(fn ($query) => $query->whereIn('task_id', $taskIds)->orWhereIn('id', $loneLineIds))
            ->select('notifications.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY '.ForYouGroupsQuery::KEY.' ORDER BY created_at DESC, id DESC) as group_row_number');

        $lines = DatabaseNotification::query()
            ->fromSub($ranked, 'notifications')
            ->where('group_row_number', '<=', self::LINES_PER_GROUP)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (DatabaseNotification $line): string => $line->task_id === null ? (string) $line->id : (string) $line->task_id);

        $tasks = $this->applyVisibleTasksScope
            ->handle(Task::query()->with('container')->whereHas('container')->whereIn('tasks.id', $taskIds), $user)
            ->get()
            ->keyBy('id');
        $visibleTaskIds = $tasks->pluck('id')->map(fn ($id): int => (int) $id)->values();
        $results = $user->isGuest() ? collect() : $this->results($visibleTaskIds);
        $waitingTaskIds = $user->isGuest() || $visibleTaskIds->isEmpty()
            ? collect()
            : AiTaskAgentState::query()
                ->withoutGlobalScope('stack')
                ->where('waiting_for_user_id', $user->id)
                ->whereIn('task_id', $visibleTaskIds)
                ->pluck('task_id')
                ->flip();

        $missingWaitingTaskIds = $waitingTaskIds->keys()
            ->map(fn ($id): int => (int) $id)
            ->filter(function (int $taskId) use ($lines): bool {
                /** @var Collection<int, DatabaseNotification>|null $groupLines */
                $groupLines = $lines->get((string) $taskId);

                return $groupLines !== null
                    && ! $groupLines->contains(fn (DatabaseNotification $line): bool => ActivityKind::from($line->data['kind'])->waitsOnYou());
            })
            ->values();
        $extraWaitingLines = $this->waitingLines($user, $view, $missingWaitingTaskIds);

        return $groups
            ->map(function (stdClass $group) use ($view, $lines, $tasks, $results, $waitingTaskIds, $extraWaitingLines): ?ForYouGroupData {
                /** @var Collection<int, DatabaseNotification>|null $groupLines */
                $groupLines = $lines->get((string) $group->group_key);

                if ($groupLines === null || $groupLines->isEmpty()) {
                    return null;
                }

                $taskId = $group->task_id === null ? null : (int) $group->task_id;
                $extraWaitingLine = $taskId === null ? null : $extraWaitingLines->get($taskId);

                if ($extraWaitingLine instanceof DatabaseNotification) {
                    $groupLines = $groupLines->concat([$extraWaitingLine]);
                }

                $task = $taskId === null ? null : $tasks->get($taskId);
                $remindAt = $view === ForYouView::Later && $group->min_remind_at !== null
                    ? (string) $group->min_remind_at
                    : null;

                return new ForYouGroupData(
                    key: (string) $groupLines->first()->id,
                    task: $task === null ? null : TodoTaskSummaryData::fromModel($task),
                    lines: $groupLines->map(fn (DatabaseNotification $line): ActivityData => ActivityData::fromModel($line))->values()->all(),
                    unread_count: (int) $group->unread_count,
                    needs_you: $taskId !== null
                        && $waitingTaskIds->has($taskId)
                        && $groupLines->contains(fn (DatabaseNotification $line): bool => ActivityKind::from($line->data['kind'])->waitsOnYou()),
                    result: $taskId === null ? null : $results->get($taskId),
                    remind_at: $remindAt === null ? null : Carbon::parse($remindAt)->toIso8601String(),
                    updated_at: $groupLines->first()->created_at->toIso8601String(),
                );
            })
            ->filter()
            ->values();
    }

    /**
     * The newest result an agent posted on each task: its answer, verdict and pull request.
     *
     * @param  Collection<int, int>  $taskIds
     * @return Collection<int, TodoCommentSummaryData>
     */
    private function results(Collection $taskIds): Collection
    {
        if ($taskIds->isEmpty()) {
            return collect();
        }

        $newestRuns = AiRun::query()
            ->withoutGlobalScope('stack')
            ->whereIn('task_id', $taskIds)
            ->whereNotNull('result_comment_id')
            ->groupBy('task_id')
            ->selectRaw('MAX(id)');

        return TaskComment::query()
            ->withTrashed()
            ->whereIn('id', AiRun::query()->withoutGlobalScope('stack')->whereIn('id', $newestRuns)->select('result_comment_id'))
            ->with(['user', 'resultRun:id,result_comment_id,status,review_verdict,pull_request_url'])
            ->get()
            ->mapWithKeys(fn (TaskComment $comment): array => [(int) $comment->task_id => TodoCommentSummaryData::fromModel($comment)]);
    }

    /**
     * Find the newest waiting (question or plan) line for tasks where an agent is still waiting on
     * the person, in case newer updates pushed it past `LINES_PER_GROUP`.
     *
     * @param  Collection<int, int>  $taskIds
     * @return Collection<int, DatabaseNotification>
     */
    private function waitingLines(User $user, ForYouView $view, Collection $taskIds): Collection
    {
        if ($taskIds->isEmpty()) {
            return collect();
        }

        $waitingKinds = array_map(
            fn (ActivityKind $kind): string => '"kind":"'.$kind->value.'"',
            array_filter(ActivityKind::cases(), fn (ActivityKind $kind): bool => $kind->waitsOnYou()),
        );

        return $this->forYouGroupsQuery->lines($user, $view)
            ->whereIn('task_id', $taskIds)
            ->where(function ($query) use ($waitingKinds): void {
                foreach ($waitingKinds as $pattern) {
                    $query->orWhere('data', 'like', '%'.$pattern.'%');
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (DatabaseNotification $line): bool => ActivityKind::from($line->data['kind'])->waitsOnYou())
            ->unique('task_id')
            ->keyBy('task_id');
    }

    /**
     * The newest rows, and in a full inbox also the new rows past them, so "New" and the badge
     * never count a row the list leaves out.
     *
     * @return Collection<int, stdClass>
     */
    private function newestGroups(User $user, ForYouView $view, ?string $project): Collection
    {
        $newest = fn (bool $onlyNew): Collection => $this->forYouGroupsQuery->handle($user, $view, $project, $onlyNew)
            ->orderByDesc('last_at')
            ->limit(self::LIMIT)
            ->get();
        $groups = $newest(false);

        if ($view !== ForYouView::Inbox || $groups->count() < self::LIMIT) {
            return $groups;
        }

        return $groups->concat($newest(true))
            ->unique('group_key')
            ->sortByDesc('last_at')
            ->values();
    }
}
