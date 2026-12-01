<?php

namespace App\Actions\ForYou\Helpers;

use App\Enums\ActivityKind;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * The person's newest activity lines that stand on their own, split the way the For you page shows
 * them: what waits on them, and updates. A line that came with a todo is shown on that todo
 * (`Todo::activity`), and with it under Done once cleared, so it is left out here.
 */
class LoadForYouLines
{
    /** How many of the newest lines the page reads. */
    public const int LIMIT = 200;

    /**
     * An agent's question or plan waits on the person only while the agent still waits on them on
     * that task: once they answer or decide, its line is an update like any other.
     *
     * @param  bool  $archived  the lines the person cleared, instead of the ones they have not
     * @param  string|null  $project  a project's public id, to keep only lines about its tasks
     * @return array{needs: Collection<int, DatabaseNotification>, updates: Collection<int, DatabaseNotification>}
     */
    public function handle(User $user, bool $archived = false, ?string $project = null): array
    {
        $lines = $user->notifications()
            ->whereNull('todo_id')
            ->when(
                $archived,
                fn ($query) => $query->whereNotNull('archived_at'),
                fn ($query) => $query->whereNull('archived_at'),
            )
            ->when($project !== null, fn ($query) => $query->whereIn(
                'task_id',
                Task::query()->select('id')->whereHas('container', fn (Builder $container) => $container->where('public_id', $project)),
            ))
            ->limit(self::LIMIT)
            ->get();

        $waitingTaskIds = AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->where('waiting_for_user_id', $user->id)
            ->pluck('task_id')
            ->flip();

        [$needs, $updates] = $lines->partition(
            fn (DatabaseNotification $line): bool => ActivityKind::from($line->data['kind'])->waitsOnYou()
                && $waitingTaskIds->has($line->task_id),
        );

        return ['needs' => $needs->values(), 'updates' => $updates->values()];
    }
}
