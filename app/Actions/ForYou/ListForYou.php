<?php

namespace App\Actions\ForYou;

use App\Actions\Activity\Data\ActivityData;
use App\Actions\ForYou\Data\ForYouData;
use App\Actions\ForYou\Data\ForYouTodoData;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\Helpers\ForYouTodosQuery;
use App\Actions\ForYou\Helpers\LoadForYouLines;
use App\Actions\Todo\Data\TodoData;
use App\Enums\ForYouView;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class ListForYou
{
    /** How many todos a view lists. */
    public const int TODO_LIMIT = 200;

    public function __construct(
        private readonly ForYouTodosQuery $forYouTodosQuery,
        private readonly LoadForYouLines $loadForYouLines,
    ) {}

    /**
     * One view of the For you page: what waits on the person, their todos, and updates. A line that
     * came with a todo is shown on that todo, never as an update, and goes with the todo when it is
     * done. Unread keeps only what the person has not opened yet; Cleared lists every cleared line
     * as an update.
     */
    public function handle(User $user, ListForYouData $data): ForYouData
    {
        $view = $data->view;
        $isUnreadView = $view === ForYouView::Unread;
        $lines = $view->showsNeeds() || $view->showsUpdates()
            ? $this->loadForYouLines->handle($user, archived: $view === ForYouView::Cleared, project: $data->project)
            : ['needs' => collect(), 'updates' => collect()];

        $updates = match ($view) {
            ForYouView::People => $lines['updates']->where('from_agent', false),
            ForYouView::Agents => $lines['updates']->where('from_agent', true),
            ForYouView::Cleared => $lines['needs']->concat($lines['updates'])->sortByDesc('created_at'),
            default => $lines['updates'],
        };

        return new ForYouData(
            needs: $view->showsNeeds() ? $this->activity($lines['needs'], onlyUnread: $isUnreadView) : [],
            todos: $this->todos($user, $data)
                ->map(fn (Todo $todo): ForYouTodoData => new ForYouTodoData(
                    TodoData::fromModel($todo),
                    $todo->activity === null ? null : ActivityData::fromModel($todo->activity),
                ))
                ->all(),
            updates: $view === ForYouView::NeedsYou ? [] : $this->activity($updates, onlyUnread: $isUnreadView),
        );
    }

    /**
     * @return Collection<int, Todo>
     */
    private function todos(User $user, ListForYouData $data): Collection
    {
        $query = $this->forYouTodosQuery->handle($user, $data->view, $data->project);

        if ($query === null) {
            return collect();
        }

        match ($data->view) {
            ForYouView::Done => $query->orderByDesc('completed_at'),
            ForYouView::Upcoming => $query->orderBy('remind_at')->orderBy('created_at'),
            ForYouView::Unread => $query
                ->whereHas('activity', fn (Builder $line) => $line->whereNull('read_at'))
                ->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderBy('created_at'),
            default => $query->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderBy('created_at'),
        };

        return $query->with([...TodoData::relations(), 'activity'])->limit(self::TODO_LIMIT)->get();
    }

    /**
     * @param  Collection<int, DatabaseNotification>  $lines
     * @return array<int, ActivityData>
     */
    private function activity(Collection $lines, bool $onlyUnread): array
    {
        return $lines
            ->when($onlyUnread, fn (Collection $lines) => $lines->whereNull('read_at'))
            ->map(fn (DatabaseNotification $line): ActivityData => ActivityData::fromModel($line))
            ->values()
            ->all();
    }
}
