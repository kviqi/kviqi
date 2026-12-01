<?php

namespace App\Actions\Container\Helpers;

use App\Actions\AgentLane\Helpers\StartLaneAgents;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ReassignContainerTasksToStatusSet
{
    public function __construct(
        private readonly StartLaneAgents $startLaneAgents,
    ) {}

    /**
     * Point this container's tasks and secondary placements at statuses in the new set.
     * Match by name, then by type, then the first status in the set. No agent starts from
     * these moves, since nobody chose the lanes.
     *
     * @throws ValidationException when the status set has no statuses
     */
    public function handle(Container $container, StatusSet $statusSet): void
    {
        if ((int) $container->status_set_id === (int) $statusSet->id) {
            return;
        }

        $statuses = $statusSet->statuses()->orderBy('sort_order')->orderBy('id')->get();

        $this->startLaneAgents->withoutStarting(fn () => $container->tasks()->with('status')->orderBy('id')->each(function (Task $task) use ($statuses): void {
            $task->update([
                'status_id' => $this->matchingStatus($task->status, $statuses)->id,
            ]);
        }));

        $container->taskContainerPlacements()->with('status')->orderBy('id')->each(function (TaskContainerPlacement $placement) use ($statuses): void {
            $placement->update([
                'status_id' => $this->matchingStatus($placement->status, $statuses)->id,
            ]);
        });
    }

    /**
     * @param  Collection<int, Status>  $statuses
     *
     * @throws ValidationException
     */
    private function matchingStatus(?Status $current, Collection $statuses): Status
    {
        if ($current !== null) {
            $sameName = $statuses->first(
                fn (Status $status): bool => mb_strtolower($status->name) === mb_strtolower($current->name),
            );

            if ($sameName instanceof Status) {
                return $sameName;
            }

            $sameType = $statuses->first(
                fn (Status $status): bool => $status->type === $current->type,
            );

            if ($sameType instanceof Status) {
                return $sameType;
            }
        }

        $fallback = $statuses->first();

        if (! $fallback instanceof Status) {
            throw ValidationException::withMessages([
                'status_set_key' => ['The selected status set has no statuses.'],
            ]);
        }

        return $fallback;
    }
}
