<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Stack\Helpers\LeaveConversationsOutsideProjects;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Models\Container;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SyncContainerUsers
{
    public function __construct(
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly LeaveConversationsOutsideProjects $leaveConversationsOutsideProjects,
    ) {}

    /**
     * Sync the users assigned to a container. A guest taken off it leaves its chats and
     * channels, as they can no longer see the container.
     *
     * @throws ValidationException when any user does not belong to the container's stack
     */
    public function handle(Container $container, SyncContainerUsersData $data, User $actor): ContainerData
    {
        $userIds = $this->resolveUsersByEmail->handle($actor, $data->user_emails, 'user_emails') ?? [];

        $validUserCount = User::query()
            ->where('stack_id', $container->stack_id)
            ->whereIn('id', $userIds)
            ->count();

        if ($validUserCount !== count($userIds)) {
            throw ValidationException::withMessages([
                'user_emails' => ['One or more users do not belong to this stack.'],
            ]);
        }

        $changes = $container->users()->sync($userIds);

        User::query()
            ->whereKey($changes['detached'])
            ->get()
            ->reject(fn (User $user): bool => $user->seesWholeStack())
            ->each(fn (User $guest) => $this->leaveConversationsOutsideProjects->handle($guest));

        $container->load(['statusSet.statuses', 'users']);
        $container->loadCount('tasks as tasks_count');

        $this->broadcastStackChange->forUser($actor, 'container', $container->public_id);

        return ContainerData::fromModel($container);
    }
}
