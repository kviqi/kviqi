<?php

namespace App\Actions\SprintSeries\Helpers;

use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Enums\ContainerType;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\StatusSet;
use App\Models\User;

class CreateSeriesBacklogContainer
{
    public function __construct(
        private readonly GenerateContainerPublicId $generateContainerPublicId,
        private readonly GenerateStackKey $generateStackKey,
    ) {}

    public function handle(SprintSeries $series, User $creator): Container
    {
        $statusSet = StatusSet::create([
            'stack_id' => $series->stack_id,
            'name' => "{$series->name} Backlog",
            'key' => $this->generateStackKey->fromName('backlog-'.$series->public_id, $series->stack_id, StatusSet::class),
        ]);

        $statusSet->statuses()->createMany([
            ['key' => 'new', 'name' => 'New', 'type' => StatusType::Open->value, 'sort_order' => 0],
            ['key' => 'unscoped', 'name' => 'Unscoped', 'type' => StatusType::Open->value, 'sort_order' => 1],
            ['key' => 'backlog', 'name' => 'Backlog', 'type' => StatusType::Open->value, 'sort_order' => 2],
            ['key' => 'soon', 'name' => 'Soon', 'type' => StatusType::Open->value, 'sort_order' => 3],
        ]);

        $container = Container::create([
            'stack_id' => $series->stack_id,
            'public_id' => $this->generateContainerPublicId->handle(),
            'type' => ContainerType::List->value,
            'name' => "{$series->name} Backlog",
            'description' => 'Series backlog container.',
            'status_set_id' => $statusSet->id,
            'sprint_series_id' => $series->id,
            'sprint_series_role' => 'backlog',
        ]);

        $container->users()->sync([$creator->id]);

        return $container;
    }
}
