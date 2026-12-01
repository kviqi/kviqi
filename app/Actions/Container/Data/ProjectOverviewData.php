<?php

namespace App\Actions\Container\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a project is going, for its overview: its top-level tasks counted, and
 * the ones that need someone to look at them.
 */
#[TypeScript]
class ProjectOverviewData extends Data
{
    /**
     * @param  DataCollection<int, ProjectAttentionTaskData>  $needs_attention
     */
    public function __construct(
        public readonly int $task_count,
        public readonly int $done_count,
        public readonly int $active_count,
        public readonly int $overdue_count,
        public readonly int $stuck_count,
        public readonly int $due_this_week_count,
        public readonly int $unassigned_count,
        #[DataCollectionOf(ProjectAttentionTaskData::class)]
        public readonly DataCollection $needs_attention,
    ) {}
}
