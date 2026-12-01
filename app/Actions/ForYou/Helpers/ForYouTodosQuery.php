<?php

namespace App\Actions\ForYou\Helpers;

use App\Enums\ForYouView;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The person's todos a For you view lists, by the same scopes as the todos list: open ones that
 * are not snoozed, Upcoming the snoozed ones, Done the done ones. Unread takes snoozed ones too,
 * so an unopened line on a snoozed todo is never out of sight.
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

        $today = now()->toDateString();

        return match ($view) {
            ForYouView::Everything => $query->open()->due(),
            ForYouView::Unread => $query->open(),
            ForYouView::Today => $query->open()->due()->where(fn (Builder $due) => $due
                ->whereDate('deadline', '<=', $today)
                ->orWhereDate('todo_date', '<=', $today)),
            ForYouView::Upcoming => $query->open()->snoozed(),
            ForYouView::NoDate => $query->open()->due()->whereNull('deadline')->whereNull('todo_date'),
            ForYouView::Done => $query->whereNotNull('completed_at'),
            default => null,
        };
    }
}
