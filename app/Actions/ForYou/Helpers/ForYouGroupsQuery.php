<?php

namespace App\Actions\ForYou\Helpers;

use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\ForYouView;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

/**
 * The person's activity lines, one row for each task they are about, the way the For you page lists
 * them: the inbox holds tasks with a line that is not put off until later, Later the tasks whose
 * every line is, and Done the tasks with lines the person cleared. A line no longer about a task is
 * a row of its own.
 */
class ForYouGroupsQuery
{
    /** What a line is grouped by: its task, or itself when it has none. */
    public const string KEY = 'COALESCE(CAST(task_id AS VARCHAR(36)), CAST(id AS VARCHAR(36)))';

    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * One row for each group: `group_key`, `task_id` and `last_at`, the time of its newest line.
     *
     * @param  bool  $onlyNew  keep only groups with a line the person has not read
     * @param  string|null  $project  a project's public id, to keep only tasks in it
     */
    public function handle(User $user, ForYouView $view, ?string $project = null, bool $onlyNew = false): QueryBuilder
    {
        $now = now();
        $isDue = '(remind_at IS NULL OR remind_at <= ?)';

        $query = $this->lines($user, $view, $project)
            ->toBase()
            ->select([
                DB::raw(self::KEY.' as group_key'),
                DB::raw('MAX(task_id) as task_id'),
                DB::raw('MAX(created_at) as last_at'),
                DB::raw('SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count'),
                DB::raw('MIN(remind_at) as min_remind_at'),
            ])
            ->groupBy('group_key');

        if ($view === ForYouView::Inbox) {
            $query->havingRaw("MAX(CASE WHEN {$isDue} THEN 1 ELSE 0 END) = 1", [$now]);
        }

        if ($view === ForYouView::Later) {
            $query->havingRaw("MAX(CASE WHEN {$isDue} THEN 1 ELSE 0 END) = 0", [$now]);
        }

        if ($onlyNew) {
            $query->havingRaw("MAX(CASE WHEN read_at IS NULL AND {$isDue} THEN 1 ELSE 0 END) = 1", [$now]);
        }

        return $query;
    }

    /**
     * The lines a view groups: those the person has not cleared, or for Done those they have.
     *
     * @return Builder<DatabaseNotification>
     */
    public function lines(User $user, ForYouView $view, ?string $project = null): Builder
    {
        return $user->notifications()
            ->getQuery()
            ->reorder()
            ->when(
                $view === ForYouView::Done,
                fn (Builder $query) => $query->whereNotNull('archived_at'),
                fn (Builder $query) => $query->whereNull('archived_at'),
            )
            ->when($project !== null, fn (Builder $query) => $query->whereIn(
                'task_id',
                $this->applyVisibleTasksScope->handle(
                    Task::query()
                        ->select('tasks.id')
                        ->whereHas('container', fn (Builder $container) => $container->withoutGlobalScope('stack')->where('public_id', $project)),
                    $user,
                ),
            ));
    }
}
