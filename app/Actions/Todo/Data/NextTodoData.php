<?php

namespace App\Actions\Todo\Data;

use App\Models\Todo;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class NextTodoData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        public readonly ?TodoTaskSummaryData $task,
    ) {}

    public static function fromModel(Todo $todo): self
    {
        $todo->loadMissing(['task.container']);

        return new self(
            public_id: $todo->public_id,
            title: $todo->title,
            task: $todo->task !== null ? TodoTaskSummaryData::fromModel($todo->task) : null,
        );
    }
}
