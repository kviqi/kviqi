<?php

namespace App\Actions\Todo;

use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\TodoData;
use App\Enums\TodoSort;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Collection;

class ListTodos
{
    /**
     * Return the authenticated user's personal todos with filters and sorting.
     *
     * When only_snoozed is true, returns open (unless include_completed) todos with
     * a future remind_at, ordered by remind_at ASC then created_at ASC. The sort
     * and include_snoozed params are ignored in that mode.
     *
     * @return Collection<int, TodoData>
     */
    public function handle(User $user, ListTodosData $data, ?int $limit = null): Collection
    {
        $query = Todo::query()
            ->where('user_id', $user->id)
            ->with(TodoData::relations());

        if (! $data->include_completed) {
            $query->open();
        }

        if ($data->only_snoozed) {
            $query
                ->snoozed()
                ->orderBy('remind_at')
                ->orderBy('created_at');
        } else {
            if (! $data->include_snoozed) {
                $query->due();
            }

            match ($data->sort) {
                TodoSort::Deadline => $query
                    ->orderByRaw('deadline IS NULL')
                    ->orderBy('deadline')
                    ->orderBy('created_at'),
                TodoSort::CreatedAtAsc => $query->orderBy('created_at'),
                TodoSort::CreatedAtDesc => $query->orderByDesc('created_at'),
            };
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query
            ->get()
            ->map(fn (Todo $todo) => TodoData::fromModel($todo));
    }
}
