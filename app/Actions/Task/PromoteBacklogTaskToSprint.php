<?php

namespace App\Actions\Task;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\PromoteBacklogTaskData;
use App\Actions\Task\Data\PromoteBacklogTaskResultData;
use App\Actions\Task\Helpers\MoveTaskToMainContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Enums\PromoteBacklogTarget;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PromoteBacklogTaskToSprint
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly MoveTaskToMainContainer $moveTaskToMainContainer,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $task, PromoteBacklogTaskData $data, User $user): PromoteBacklogTaskResultData
    {
        $task->loadMissing(['container.sprintSeries.currentSprint', 'container.sprintSeries.upcomingSprint']);
        $this->subtasks->ensureCannotMoveSubtaskMainContainer($task);

        $backlogContainer = $task->container;

        if (! $backlogContainer->isSeriesBacklog()) {
            throw ValidationException::withMessages([
                'task' => ['Only tasks in a sprint series backlog can be promoted.'],
            ]);
        }

        if ((int) $backlogContainer->stack_id !== (int) $user->stack_id && ! $user->is_admin) {
            throw ValidationException::withMessages([
                'task' => ['The selected task is invalid.'],
            ]);
        }

        $series = $backlogContainer->sprintSeries;

        if (! $series instanceof SprintSeries) {
            throw ValidationException::withMessages([
                'task' => ['The backlog container is not linked to a sprint series.'],
            ]);
        }

        $targetSprint = $this->resolveTargetSprint($series, $data);

        if ($targetSprint === null) {
            return new PromoteBacklogTaskResultData(
                task: null,
                should_prompt_create_upcoming_sprint: true,
                prompt_message: 'No upcoming sprint exists yet. Create one and retry promotion.',
                target_sprint: null,
            );
        }

        $targetSprint->loadMissing('statusSet.statuses');

        $targetStatus = $targetSprint->statusSet
            ->statuses
            ->where('type', StatusType::Open)
            ->sortBy('sort_order')
            ->first();

        if ($targetStatus === null) {
            throw ValidationException::withMessages([
                'task' => ['The target sprint has no open status for promoted backlog tasks.'],
            ]);
        }

        $this->moveTaskToMainContainer->handle($task, $targetSprint, $targetStatus);

        $freshTask = $this->placements->loadTaskForPayload($task->fresh());

        $this->broadcastStackChange->forUser($user, 'task', $freshTask->public_id);

        return new PromoteBacklogTaskResultData(
            task: $this->placements->taskData($freshTask, $user),
            should_prompt_create_upcoming_sprint: false,
            prompt_message: null,
            target_sprint: ContainerSummaryData::fromModel($targetSprint),
        );
    }

    private function resolveTargetSprint(SprintSeries $series, PromoteBacklogTaskData $data): ?Container
    {
        $series->loadMissing(['currentSprint', 'upcomingSprint']);

        if ($data->target === PromoteBacklogTarget::Current) {
            if ($series->currentSprint === null) {
                throw ValidationException::withMessages([
                    'target' => ['No current sprint exists for this sprint series.'],
                ]);
            }

            return $series->currentSprint;
        }

        return $series->upcomingSprint;
    }
}
