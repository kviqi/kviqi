<?php

namespace App\Actions\ForYou;

use App\Actions\ForYou\Data\ForYouData;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\Helpers\ForYouTodosQuery;
use App\Actions\ForYou\Helpers\LoadForYouGroups;
use App\Actions\Todo\Data\TodoData;
use App\Enums\ForYouView;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Collection;

class ListForYou
{
    /** How many todos a list shows. */
    public const int TODO_LIMIT = 200;

    public function __construct(
        private readonly ForYouTodosQuery $forYouTodosQuery,
        private readonly LoadForYouGroups $loadForYouGroups,
    ) {}

    /**
     * One list of the For you page. The inbox has a row for each task the person was told about,
     * with everything about it as one, newest change first; opening a row only marks it read.
     * Later holds the rows and todos put off until a time, Todos the person's own todos, and Done
     * the rows they cleared and the todos they finished.
     */
    public function handle(User $user, ListForYouData $data): ForYouData
    {
        return new ForYouData(
            groups: $data->view->showsGroups()
                ? $this->loadForYouGroups->handle($user, $data->view, $data->project)->all()
                : [],
            todos: $this->todos($user, $data)
                ->map(fn (Todo $todo): TodoData => TodoData::fromModel($todo))
                ->all(),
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
            ForYouView::Later => $query->orderBy('remind_at')->orderBy('created_at'),
            default => $query->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderBy('created_at'),
        };

        return $query->with(TodoData::relations())->limit(self::TODO_LIMIT)->get();
    }
}
