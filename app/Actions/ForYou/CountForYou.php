<?php

namespace App\Actions\ForYou;

use App\Actions\ForYou\Data\ForYouCountsData;
use App\Actions\ForYou\Data\ForYouProjectCountData;
use App\Actions\ForYou\Helpers\ForYouTodosQuery;
use App\Actions\ForYou\Helpers\LoadForYouLines;
use App\Enums\ForYouView;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

class CountForYou
{
    public function __construct(
        private readonly ForYouTodosQuery $forYouTodosQuery,
        private readonly LoadForYouLines $loadForYouLines,
    ) {}

    /**
     * Count each For you view by the same rules as `ListForYou`, and the projects the person has
     * open todos in. Unread is the shared `activity_unread_count`, so it is not counted here.
     */
    public function handle(User $user): ForYouCountsData
    {
        $lines = $this->loadForYouLines->handle($user);
        $todos = $this->forYouTodosQuery->handle($user, ForYouView::Everything)->count();
        $agentUpdates = $lines['updates']->filter(fn (DatabaseNotification $line): bool => (bool) $line->from_agent)->count();

        return new ForYouCountsData(
            everything: $lines['needs']->count() + $todos + $lines['updates']->count(),
            needs_you: $lines['needs']->count(),
            todos: $todos,
            today: $this->forYouTodosQuery->handle($user, ForYouView::Today)->count(),
            upcoming: $this->forYouTodosQuery->handle($user, ForYouView::Upcoming)->count(),
            no_date: $this->forYouTodosQuery->handle($user, ForYouView::NoDate)->count(),
            people: $lines['updates']->count() - $agentUpdates,
            agents: $agentUpdates,
            projects: $this->projects($user),
        );
    }

    /**
     * The projects of the tasks the person's open todos are on, most todos first.
     *
     * @return array<int, ForYouProjectCountData>
     */
    private function projects(User $user): array
    {
        return DB::table('todos')
            ->join('tasks', 'tasks.id', '=', 'todos.task_id')
            ->join('containers', 'containers.id', '=', 'tasks.container_id')
            ->whereIn('todos.id', $this->forYouTodosQuery->handle($user, ForYouView::Everything)->select('id'))
            ->whereNull('tasks.deleted_at')
            ->whereNull('containers.deleted_at')
            ->groupBy('containers.public_id', 'containers.name')
            ->select(['containers.public_id', 'containers.name'])
            ->selectRaw('COUNT(*) as todo_count')
            ->orderByDesc('todo_count')
            ->get()
            ->map(fn (object $row): ForYouProjectCountData => new ForYouProjectCountData($row->public_id, $row->name, (int) $row->todo_count))
            ->all();
    }
}
