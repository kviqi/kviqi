<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Data\CreateContainerData;
use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\Helpers\ResolveStatusSetByKey;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateContainer
{
    public function __construct(
        private readonly GenerateContainerPublicId $generateContainerPublicId,
        private readonly ResolveStatusSetByKey $resolveStatusSetByKey,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Create a new list or project container.
     *
     * Sprint containers are created only through sprint series actions.
     *
     * @throws ValidationException when the status set does not belong to the user's stack
     */
    public function handle(User $user, CreateContainerData $data): ContainerData
    {
        if ($data->type === ContainerType::Sprint->value) {
            throw ValidationException::withMessages([
                'type' => ['Sprint containers must be created through a sprint series. Use POST /api/v1/sprint-series instead.'],
            ]);
        }

        $statusSet = $this->resolveStatusSetByKey->handle($user, $data->status_set_key);

        $container = Container::create([
            'stack_id' => $user->stack_id,
            'public_id' => $this->generateContainerPublicId->handle(),
            'type' => $data->containerType()->value,
            'name' => $data->name,
            'description' => $data->description,
            'status_set_id' => $statusSet->id,
            'start_date' => $data->start_date,
            'end_date' => $data->end_date,
        ]);

        $container->users()->attach($user->id);

        $container->load(['statusSet.statuses', 'users']);
        $container->loadCount('tasks as tasks_count');

        $this->broadcastStackChange->forUser($user, 'container', $container->public_id);

        return ContainerData::fromModel($container);
    }
}
