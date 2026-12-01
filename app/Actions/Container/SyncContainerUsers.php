<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Models\Container;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SyncContainerUsers
{
    public function __construct(
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Sync the users assigned to a container.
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

        $container->users()->sync($userIds);

        $container->load(['statusSet.statuses', 'users']);
        $container->loadCount('tasks as tasks_count');

        $this->broadcastStackChange->forUser($actor, 'container', $container->public_id);

        return ContainerData::fromModel($container);
    }
}
