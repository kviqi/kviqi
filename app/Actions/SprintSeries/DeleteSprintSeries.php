<?php

namespace App\Actions\SprintSeries;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteSprintSeries
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a series. The database removes its sprint containers with it, so deleted
     * tasks and placements left in them, and bookmarks of them and of the series, are removed for good first.
     *
     * @throws ValidationException when any linked sprint container has live tasks or placements, naming them
     */
    public function handle(SprintSeries $series): void
    {
        $containerIds = $series->containers()->withTrashed()->pluck('id')->all();

        $blockingContainerIds = Task::query()->whereIn('container_id', $containerIds)->distinct()->pluck('container_id')
            ->merge(TaskContainerPlacement::query()->whereIn('container_id', $containerIds)->distinct()->pluck('container_id'))
            ->unique()
            ->all();

        if ($blockingContainerIds !== []) {
            $names = $series->containers()->withTrashed()
                ->whereIn('id', $blockingContainerIds)
                ->orderByRaw("case when sprint_series_role = 'backlog' then 0 else 1 end")
                ->orderBy('series_sequence')
                ->orderBy('id')
                ->pluck('name')
                ->implode(', ');

            throw ValidationException::withMessages([
                'sprint_series' => [
                    "These still have tasks: {$names}. Move or delete their tasks before deleting the series.",
                ],
            ]);
        }

        DB::transaction(function () use ($series, $containerIds): void {
            TaskContainerPlacement::onlyTrashed()->whereIn('container_id', $containerIds)->forceDelete();

            $trashedTaskIds = Task::onlyTrashed()->whereIn('container_id', $containerIds)->pluck('id')->all();
            Task::onlyTrashed()->whereIn('parent_task_id', $trashedTaskIds)->forceDelete();
            Task::onlyTrashed()->whereIn('id', $trashedTaskIds)->forceDelete();

            Bookmark::query()
                ->withoutGlobalScope('stack')
                ->whereMorphedTo('bookmarkable', Container::class)
                ->whereIn('bookmarkable_id', $containerIds)
                ->delete();

            Bookmark::query()
                ->withoutGlobalScope('stack')
                ->whereMorphedTo('bookmarkable', $series)
                ->delete();

            $series->delete();
        });

        $stackId = (int) $series->stack_id;
        $publicId = $series->public_id;

        $this->broadcastStackChange->forStackId($stackId, 'sprint_series', $publicId);
    }
}
