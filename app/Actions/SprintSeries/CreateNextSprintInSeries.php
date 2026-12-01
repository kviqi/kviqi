<?php

namespace App\Actions\SprintSeries;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\SprintSeries\Data\CreateNextSprintInSeriesData;
use App\Actions\SprintSeries\Helpers\CreateSeriesSprintContainer;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateNextSprintInSeries
{
    public function __construct(
        private readonly CreateSeriesSprintContainer $createSeriesSprintContainer,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(
        User $user,
        SprintSeries $series,
        CreateNextSprintInSeriesData $data,
    ): ContainerData {
        $series->loadMissing(['latestSprint']);

        $previousSprint = $series->latestSprint;

        if ($previousSprint === null) {
            throw ValidationException::withMessages([
                'sprint_series' => ['This series has no previous sprint to continue from.'],
            ]);
        }

        $nextSequence = (int) $previousSprint->series_sequence + 1;
        $startDate = CarbonImmutable::parse($previousSprint->end_date)
            ->addDay()
            ->toDateString();
        $sprintName = $data->name ?? "Sprint {$nextSequence}";

        $memberUserIds = $previousSprint->users()->pluck('users.id')->all();

        $container = DB::transaction(function () use (
            $series,
            $user,
            $sprintName,
            $startDate,
            $nextSequence,
            $memberUserIds,
        ): Container {
            return $this->createSeriesSprintContainer->handle(
                series: $series,
                creator: $user,
                name: $sprintName,
                startDate: $startDate,
                seriesSequence: $nextSequence,
                memberUserIds: $memberUserIds,
            );
        });

        $container->load(['statusSet.statuses', 'users']);
        $container->loadCount('tasks as tasks_count');

        $this->broadcastStackChange->forUser($user, 'sprint_series', $series->public_id);

        return ContainerData::fromModel($container);
    }
}
