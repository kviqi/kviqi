<?php

namespace App\Actions\ForYou;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\ForYou\Data\ForYouCountsData;
use App\Actions\ForYou\Data\ForYouProjectCountData;
use App\Actions\ForYou\Helpers\ForYouGroupsQuery;
use App\Actions\ForYou\Helpers\ForYouTodosQuery;
use App\Enums\ForYouView;
use App\Models\Container;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CountForYou
{
    public function __construct(
        private readonly ForYouTodosQuery $forYouTodosQuery,
        private readonly ForYouGroupsQuery $forYouGroupsQuery,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * Count each For you list by the same rules as `ListForYou`, a task once however many lines it
     * has, and the projects of the tasks in the inbox.
     */
    public function handle(User $user): ForYouCountsData
    {
        return new ForYouCountsData(
            inbox: $this->groups($user, ForYouView::Inbox),
            inbox_new: $this->countNew($user),
            later: $this->groups($user, ForYouView::Later) + $this->forYouTodosQuery->handle($user, ForYouView::Later)->count(),
            todos: $this->forYouTodosQuery->handle($user, ForYouView::Todos)->count(),
            projects: $this->projects($user),
            next_reminder_at: $this->nextReminderAt($user),
        );
    }

    /** When the soonest task or todo put off until later comes back. */
    private function nextReminderAt(User $user): ?string
    {
        return collect([
            $this->forYouGroupsQuery->lines($user, ForYouView::Later)->where('remind_at', '>', now())->min('remind_at'),
            $this->forYouTodosQuery->handle($user, ForYouView::Later)->min('remind_at'),
        ])
            ->filter()
            ->map(fn (string $at): Carbon => Carbon::parse($at))
            ->min()
            ?->toIso8601String();
    }

    /** The tasks in the inbox with something the person has not read: the number on the For you badge. */
    public function countNew(User $user): int
    {
        return DB::query()->fromSub($this->forYouGroupsQuery->handle($user, ForYouView::Inbox, onlyNew: true), 'groups')->count();
    }

    private function groups(User $user, ForYouView $view): int
    {
        return DB::query()->fromSub($this->forYouGroupsQuery->handle($user, $view), 'groups')->count();
    }

    /**
     * The projects of the tasks in the inbox, most tasks first.
     *
     * @return array<int, ForYouProjectCountData>
     */
    private function projects(User $user): array
    {
        $visibleContainers = $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack'), $user)
            ->select('containers.id');

        return DB::query()
            ->fromSub($this->forYouGroupsQuery->handle($user, ForYouView::Inbox), 'groups')
            ->join('tasks', 'tasks.id', '=', 'groups.task_id')
            ->join('containers', 'containers.id', '=', 'tasks.container_id')
            ->whereIn('containers.id', $visibleContainers)
            ->whereNull('tasks.deleted_at')
            ->whereNull('containers.deleted_at')
            ->groupBy('containers.public_id', 'containers.name')
            ->select(['containers.public_id', 'containers.name'])
            ->selectRaw('COUNT(*) as task_count')
            ->orderByDesc('task_count')
            ->get()
            ->map(fn (object $row): ForYouProjectCountData => new ForYouProjectCountData($row->public_id, $row->name, (int) $row->task_count))
            ->all();
    }
}
