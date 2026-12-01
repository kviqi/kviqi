<?php

namespace App\Actions\SprintSeries\Data;

use App\Models\Container;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The backlog or a sprint of a series, as its settings page lists it. `task_count`
 * counts its tasks and the tasks placed in it from elsewhere: while it is above
 * zero, the series cannot be deleted. `can_open` is false when the viewer cannot
 * open that container, so the page shows its name without a link.
 */
#[TypeScript]
class SprintSeriesContainerData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly bool $is_backlog,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly bool $is_ended,
        public readonly int $task_count,
        public readonly bool $can_open,
    ) {}

    public static function fromModel(Container $container, bool $canOpen): self
    {
        return new self(
            public_id: $container->public_id,
            name: $container->name,
            is_backlog: $container->isSeriesBacklog(),
            start_date: $container->start_date?->toDateString(),
            end_date: $container->end_date?->toDateString(),
            is_ended: $container->hasEnded(),
            task_count: (int) $container->getAttribute('tasks_count') + (int) $container->getAttribute('task_container_placements_count'),
            can_open: $canOpen,
        );
    }
}
