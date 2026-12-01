<?php

namespace App\Actions\SprintSeries\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Models\SprintSeries;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SprintSeriesData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly StatusSetData $status_set,
        public readonly int $length_days,
        public readonly ?ContainerSummaryData $backlog_container,
        public readonly ?ContainerSummaryData $current_sprint,
        public readonly ?ContainerSummaryData $upcoming_sprint,
        public readonly ?ContainerSummaryData $latest_sprint,
        public readonly bool $needs_next_sprint,
        public readonly string $created_at,
    ) {}

    public static function fromModel(SprintSeries $series): self
    {
        $series->loadMissing(['statusSet.statuses', 'backlogContainer', 'latestSprint', 'currentSprint', 'upcomingSprint']);

        $backlogContainer = $series->backlogContainer;
        $latestSprint = $series->latestSprint;
        $currentSprint = $series->currentSprint;
        $upcomingSprint = $series->upcomingSprint;

        $needsNextSprint = $latestSprint !== null
            && $latestSprint->hasEnded()
            && $currentSprint === null;

        return new self(
            public_id: $series->public_id,
            name: $series->name,
            status_set: StatusSetData::fromModel($series->statusSet),
            length_days: $series->length_days,
            backlog_container: $backlogContainer !== null
                ? ContainerSummaryData::fromModel($backlogContainer)
                : null,
            current_sprint: $currentSprint !== null
                ? ContainerSummaryData::fromModel($currentSprint)
                : null,
            upcoming_sprint: $upcomingSprint !== null
                ? ContainerSummaryData::fromModel($upcomingSprint)
                : null,
            latest_sprint: $latestSprint !== null
                ? ContainerSummaryData::fromModel($latestSprint)
                : null,
            needs_next_sprint: $needsNextSprint,
            created_at: $series->created_at->toIso8601String(),
        );
    }
}
