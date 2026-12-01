<?php

namespace App\Actions\SprintSeries;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\SprintSeries\Data\CarryOverSprintTasksData;
use App\Actions\SprintSeries\Data\CarryOverSprintTasksResultData;
use App\Enums\ContainerType;
use App\Jobs\CarryOverSprintTasksJob;
use App\Models\Container;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarryOverSprintTasks
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, CarryOverSprintTasksData $data): CarryOverSprintTasksResultData
    {
        $source = $this->resolveSprintContainer($user, $data->source_sprint_public_id, 'source_sprint_public_id');
        $target = $this->resolveSprintContainer($user, $data->target_sprint_public_id, 'target_sprint_public_id');

        if ((int) $source->id === (int) $target->id) {
            throw ValidationException::withMessages([
                'target_sprint_public_id' => ['The source and target sprints must be different.'],
            ]);
        }

        $jobId = (string) Str::uuid();
        $queuedAt = now()->toIso8601String();

        CarryOverSprintTasksJob::dispatch(
            jobId: $jobId,
            sourceContainerId: $source->id,
            targetContainerId: $target->id,
            actorUserId: $user->id,
            includeDone: $data->include_done ?? false,
        );

        return new CarryOverSprintTasksResultData(
            job_id: $jobId,
            queued_at: $queuedAt,
        );
    }

    /**
     * @throws ValidationException
     */
    private function resolveSprintContainer(User $user, string $publicId, string $field): Container
    {
        /** @var Container|null $container */
        $container = $this->applyVisibleContainersScope
            ->handle(
                Container::query()
                    ->where('public_id', $publicId)
                    ->where('type', ContainerType::Sprint->value),
                $user,
            )
            ->first();

        if ($container === null) {
            throw ValidationException::withMessages([
                $field => ['The selected sprint is invalid.'],
            ]);
        }

        return $container;
    }
}
