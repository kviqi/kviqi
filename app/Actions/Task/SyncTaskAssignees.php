<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\AssignTaskUsers;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Enums\UserKind;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncTaskAssignees
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly AssignTaskUsers $assignTaskUsers,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $task, SyncTaskAssigneesData $data, User $actor): TaskData
    {
        $contextContainer = $this->resolveAccessibleContainer->handle($actor, $data->container_public_id);

        $assigneeIds = $this->resolveUsersByEmail->handle($actor, $data->assignee_emails, 'assignee_emails') ?? [];

        $memberEmails = $contextContainer->users()
            ->pluck('email')
            ->all();
        $humanEmails = User::query()
            ->whereKey($assigneeIds)
            ->where('kind', UserKind::Human)
            ->pluck('email');

        foreach ($humanEmails as $email) {
            if (! in_array($email, $memberEmails, true)) {
                throw ValidationException::withMessages([
                    'assignee_emails' => ['One or more assignees are not members of this container.'],
                ]);
            }
        }

        DB::transaction(fn () => $this->assignTaskUsers->handle($actor, $task, $assigneeIds, $data->plan_first));

        $this->broadcastStackChange->forUser($actor, 'task', $task->public_id);

        return $this->placements->taskData($task, $actor);
    }
}
