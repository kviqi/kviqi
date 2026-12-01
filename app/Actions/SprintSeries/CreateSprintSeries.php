<?php

namespace App\Actions\SprintSeries;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\Data\SprintSeriesData;
use App\Actions\SprintSeries\Helpers\CreateSeriesBacklogContainer;
use App\Actions\SprintSeries\Helpers\CreateSeriesSprintContainer;
use App\Actions\SprintSeries\Helpers\GenerateSprintSeriesPublicId;
use App\Actions\StatusSet\Helpers\ResolveStatusSetByKey;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateSprintSeries
{
    public function __construct(
        private readonly GenerateSprintSeriesPublicId $generateSprintSeriesPublicId,
        private readonly CreateSeriesSprintContainer $createSeriesSprintContainer,
        private readonly CreateSeriesBacklogContainer $createSeriesBacklogContainer,
        private readonly ResolveStatusSetByKey $resolveStatusSetByKey,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, CreateSprintSeriesData $data): SprintSeriesData
    {
        $statusSet = $this->resolveStatusSetByKey->handle($user, $data->status_set_key);

        if (SprintSeries::where('stack_id', $user->stack_id)->where('name', $data->name)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A sprint series with this name already exists.'],
            ]);
        }

        $lengthDays = $data->length_days ?? 14;
        $firstSprintName = $data->first_sprint_name ?? 'Sprint 1';

        $series = DB::transaction(function () use ($user, $data, $statusSet, $lengthDays, $firstSprintName): SprintSeries {
            $series = SprintSeries::create([
                'stack_id' => $user->stack_id,
                'public_id' => $this->generateSprintSeriesPublicId->handle(),
                'name' => $data->name,
                'status_set_id' => $statusSet->id,
                'length_days' => $lengthDays,
            ]);

            $this->createSeriesSprintContainer->handle(
                series: $series,
                creator: $user,
                name: $firstSprintName,
                startDate: $data->start_date,
                seriesSequence: 1,
            );

            $this->createSeriesBacklogContainer->handle($series, $user);

            return $series;
        });

        $this->broadcastStackChange->forUser($user, 'sprint_series', $series->public_id);

        return SprintSeriesData::fromModel($series->fresh()->load(['backlogContainer']));
    }
}
