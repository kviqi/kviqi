<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\Helpers\ReassignContainerTasksToStatusSet;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\CreateStatusSet;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Actions\StatusSet\Helpers\ResolveStatusSetByKey;
use App\Models\Container;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class UpdateContainer
{
    public function __construct(
        private readonly ResolveStatusSetByKey $resolveStatusSetByKey,
        private readonly CreateStatusSet $createStatusSet,
        private readonly ReassignContainerTasksToStatusSet $reassignContainerTasksToStatusSet,
        private readonly SyncContainerUsers $syncContainerUsers,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Update a container. The container's type is immutable and ignored here.
     *
     * A non-empty new status set name creates a stack-wide set and assigns it
     * to this container. Existing tasks move to the closest status in that set.
     *
     * @throws ValidationException when the status set does not belong to the container's stack
     */
    public function handle(Container $container, UpdateContainerData $data, ?User $actor = null): ContainerData
    {
        DB::transaction(function () use ($container, $data, $actor): void {
            $statusSet = $this->resolveStatusSet($container, $data, $actor);

            $this->reassignContainerTasksToStatusSet->handle($container, $statusSet);

            $container->update([
                'name' => $data->name,
                'description' => $data->description,
                'visibility' => $data->visibility instanceof Optional ? $container->visibility : $data->visibility,
                'show_description' => $data->show_description instanceof Optional ? $container->show_description : $data->show_description,
                'show_done_by_default' => $data->show_done_by_default instanceof Optional ? $container->show_done_by_default : $data->show_done_by_default,
                'status_set_id' => $statusSet->id,
                'start_date' => $data->start_date,
                'end_date' => $data->end_date,
            ]);

            if ($data->sync_users) {
                if ($actor === null) {
                    throw ValidationException::withMessages([
                        'user_emails' => ['A user is required to update container access.'],
                    ]);
                }

                $this->syncContainerUsers->handle($container, SyncContainerUsersData::from([
                    'user_emails' => $data->user_emails,
                ]), $actor);
            }
        });

        $container->load(['statusSet.statuses', 'users']);
        $container->loadCount('tasks as tasks_count');

        $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container', $container->public_id);

        return ContainerData::fromModel($container);
    }

    /**
     * @throws ValidationException
     */
    private function resolveStatusSet(Container $container, UpdateContainerData $data, ?User $actor): StatusSet
    {
        $name = trim((string) $data->new_status_set_name);

        if ($name === '') {
            return $this->resolveStatusSetByKey->forStack($container->stack_id, $data->status_set_key);
        }

        if ($actor === null) {
            throw ValidationException::withMessages([
                'new_status_set_name' => ['A user is required to create a status set.'],
            ]);
        }

        try {
            $created = $this->createStatusSet->handle($actor, new UpsertStatusSetData(name: $name));
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'new_status_set_name' => $exception->errors()['name'] ?? ['A status set with this name already exists.'],
            ]);
        }

        return $this->resolveStatusSetByKey->forStack($container->stack_id, $created->key);
    }
}
