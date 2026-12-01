<?php

namespace App\Actions\Task\Data;

use App\Actions\StatusSet\Data\StatusData;
use App\Models\Task;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskSummaryData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        public readonly StatusData $status,
    ) {}

    public static function fromModel(Task $task): self
    {
        $task->loadMissing('status');

        return new self(
            public_id: $task->public_id,
            title: $task->title,
            status: StatusData::fromModel($task->status),
        );
    }
}
