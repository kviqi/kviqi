<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\AssignTaskUsers;
use App\Actions\Task\Helpers\GenerateTaskPublicId;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Actions\Team\Helpers\ResolveTeamByKey;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Enums\TaskActivityEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateSubtask
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly GenerateTaskPublicId $generateTaskPublicId,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly ResolveTeamByKey $resolveTeamByKey,
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly AssignTaskUsers $assignTaskUsers,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $parent, User $user, CreateSubtaskData $data): TaskData
    {
        $parent->loadMissing(['container.statusSet.statuses']);

        $this->subtasks->ensureCanAddSubtask($parent);
        $this->ensureContainerAcceptsNewTasks->handle($parent->container);

        $status = $this->placements->resolveStatus($parent->container, $data->status_key);
        $sortOrder = $this->subtasks->nextSubtaskSortOrder($parent->id);

        $teamId = $this->resolveTeamByKey->handle($user, $data->team_key);
        $assigneeIds = $this->resolveUsersByEmail->handle($user, $data->assignee_emails, 'assignee_emails');
        $stakeholderIds = $this->resolveUsersByEmail->handle($user, $data->stakeholder_emails, 'stakeholder_emails');

        $subtask = DB::transaction(function () use ($user, $parent, $data, $status, $sortOrder, $teamId, $assigneeIds, $stakeholderIds): Task {
            /** @var Task $subtask */
            $subtask = Task::create([
                'public_id' => $this->generateTaskPublicId->handle(),
                'container_id' => $parent->container_id,
                'parent_task_id' => $parent->id,
                'status_id' => $status->id,
                'team_id' => $teamId,
                'type' => $data->type->value,
                'title' => $data->title,
                'description' => $data->description,
                'due_date' => $data->due_date,
                'time_estimate_minutes' => $data->time_estimate_minutes,
                'sprint_points' => $data->sprint_points,
                'priority' => $data->priority?->value,
                'roi' => $data->roi?->value,
                'sort_order' => $sortOrder,
            ]);

            if ($assigneeIds !== null) {
                $this->assignTaskUsers->handle($user, $subtask, $assigneeIds);
            }

            if ($stakeholderIds !== null) {
                $subtask->stakeholders()->sync($stakeholderIds);
            }

            return $subtask;
        });

        $subtask->loadMissing(['status', 'container']);
        $this->subtasks->logSubtaskEvent($subtask, $user, TaskActivityEvent::SubtaskCreated);

        $this->broadcastStackChange->forUser($user, 'task', $subtask->public_id);

        return $this->placements->taskData($subtask, $user);
    }
}
