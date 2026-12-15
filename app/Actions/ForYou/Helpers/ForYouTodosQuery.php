<?php

namespace App\Actions\ForYou\Helpers;

use App\Enums\ForYouView;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The person's todos a For you list shows, by the same scopes as the todos list: Todos the open
 * ones that are not put off, Later the ones that are, Done the done ones. The inbox has none.
 */
class ForYouTodosQuery
{
    /**
     * @param  string|null  $project  a project's public id, to keep only todos on its tasks
     * @return Builder<Todo>|null null for a view with no todos
     */
    public function handle(User $user, ForYouView $view, ?string $project = null): ?Builder
    {
        $query = Todo::query()
            ->where('user_id', $user->id)
            ->when($project !== null, fn (Builder $query) => $query->whereHas(
                'task.container',
                fn (Builder $container) => $container->where('public_id', $project),
            ));

        return match ($view) {
            ForYouView::Todos => $query->open()->due(),
            ForYouView::Later => $query->open()->snoozed(),
            ForYouView::Done => $query->whereNotNull('completed_at'),
            ForYouView::Inbox => null,
        };
    }
}
