<?php

namespace App\Actions\SprintSeries;

use App\Actions\Container\Helpers\ReassignContainerTasksToStatusSet;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\SprintSeries\Data\SprintSeriesData;
use App\Actions\SprintSeries\Data\UpdateSprintSeriesData;
use App\Actions\StatusSet\Helpers\ResolveStatusSetByKey;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\SprintSeries;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class UpdateSprintSeries
{
    public function __construct(
        private readonly ResolveStatusSetByKey $resolveStatusSetByKey,
        private readonly ReassignContainerTasksToStatusSet $reassignContainerTasksToStatusSet,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Rename a series, change the length of sprints made from now on, or change its status set.
     *
     * A new status set applies to sprints made from now on and to every sprint that has not ended;
     * their tasks move to the closest status in the new set. Ended sprints keep theirs, and the
     * backlog keeps its own set. Sprints that already exist keep their dates when the length changes.
     *
     * @throws ValidationException
     */
    public function handle(SprintSeries $series, UpdateSprintSeriesData $data): SprintSeriesData
    {
        $nameTaken = SprintSeries::where('stack_id', $series->stack_id)
            ->where('name', $data->name)
            ->where('id', '!=', $series->id)
            ->exists();

        if ($nameTaken) {
            throw ValidationException::withMessages([
                'name' => ['A sprint series with this name already exists.'],
            ]);
        }

        $statusSet = $data->status_set_key instanceof Optional
            ? null
            : $this->resolveStatusSetByKey->forStack($series->stack_id, $data->status_set_key);

        $changedContainers = DB::transaction(function () use ($series, $data, $statusSet): array {
            $changedContainers = [];

            if ($statusSet !== null && (int) $series->status_set_id !== (int) $statusSet->id) {
                $series->containers()
                    ->where('type', ContainerType::Sprint->value)
                    ->orderBy('id')
                    ->each(function (Container $container) use ($statusSet, &$changedContainers): void {
                        if ($container->hasEnded()) {
                            return;
                        }

                        $this->reassignContainerTasksToStatusSet->handle($container, $statusSet);
                        $container->update(['status_set_id' => $statusSet->id]);
                        $changedContainers[] = $container->public_id;
                    });
            }

            $series->update([
                'name' => $data->name,
                'length_days' => $data->length_days instanceof Optional ? $series->length_days : $data->length_days,
                'status_set_id' => $statusSet !== null ? $statusSet->id : $series->status_set_id,
            ]);

            return $changedContainers;
        });

        $stackId = (int) $series->stack_id;

        foreach ($changedContainers as $containerPublicId) {
            $this->broadcastStackChange->forStackId($stackId, 'container', $containerPublicId);
        }

        $this->broadcastStackChange->forStackId($stackId, 'sprint_series', $series->public_id);

        return SprintSeriesData::fromModel($series->fresh());
    }
}
