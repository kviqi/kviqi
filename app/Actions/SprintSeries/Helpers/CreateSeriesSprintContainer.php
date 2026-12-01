<?php

namespace App\Actions\SprintSeries\Helpers;

use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\User;
use Carbon\CarbonImmutable;

class CreateSeriesSprintContainer
{
    public function __construct(
        private readonly GenerateContainerPublicId $generateContainerPublicId,
    ) {}

    /**
     * Create a sprint container instance within a series.
     *
     * @param  list<int>  $memberUserIds
     */
    public function handle(
        SprintSeries $series,
        User $creator,
        string $name,
        string $startDate,
        int $seriesSequence,
        array $memberUserIds = [],
    ): Container {
        $endDate = CarbonImmutable::parse($startDate)
            ->addDays($series->length_days - 1)
            ->toDateString();

        $container = Container::create([
            'stack_id' => $series->stack_id,
            'public_id' => $this->generateContainerPublicId->handle(),
            'type' => ContainerType::Sprint->value,
            'name' => $name,
            'description' => null,
            'status_set_id' => $series->status_set_id,
            'sprint_series_id' => $series->id,
            'series_sequence' => $seriesSequence,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $userIds = $memberUserIds !== []
            ? array_values(array_unique($memberUserIds))
            : [$creator->id];

        if (! in_array($creator->id, $userIds, true)) {
            $userIds[] = $creator->id;
        }

        $container->users()->sync($userIds);

        return $container;
    }
}
