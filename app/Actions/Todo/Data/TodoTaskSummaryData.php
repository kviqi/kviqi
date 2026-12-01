<?php

namespace App\Actions\Todo\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Models\Task;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TodoTaskSummaryData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        public readonly ContainerSummaryData $main_container,
    ) {}

    public static function fromModel(Task $task): self
    {
        $task->loadMissing('container');

        return new self(
            public_id: $task->public_id,
            title: $task->title,
            main_container: ContainerSummaryData::fromModel($task->container),
        );
    }
}
