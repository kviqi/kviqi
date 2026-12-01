<?php

namespace App\Actions\Dashboard\Data;

use App\Actions\Todo\Data\TodoData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class DashboardStatsData extends Data
{
    /**
     * @param  DataCollection<int, DashboardAssignedTaskData>  $assigned_tasks  the first of the person's open assigned tasks, soonest due first
     * @param  int  $assigned_total  how many open tasks are assigned to the person, by the same rule as `assigned_tasks`
     * @param  DataCollection<int, DashboardContainerTimeData>  $container_time_allocations
     * @param  DataCollection<int, TodoData>  $todos
     */
    public function __construct(
        #[DataCollectionOf(DashboardAssignedTaskData::class)]
        public readonly DataCollection $assigned_tasks,
        public readonly int $assigned_total,
        #[DataCollectionOf(DashboardContainerTimeData::class)]
        public readonly DataCollection $container_time_allocations,
        #[DataCollectionOf(TodoData::class)]
        public readonly DataCollection $todos,
    ) {}
}
