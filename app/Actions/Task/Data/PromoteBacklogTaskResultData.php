<?php

namespace App\Actions\Task\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class PromoteBacklogTaskResultData extends Data
{
    public function __construct(
        public readonly ?TaskData $task,
        public readonly bool $should_prompt_create_upcoming_sprint,
        public readonly ?string $prompt_message,
        public readonly ?ContainerSummaryData $target_sprint,
    ) {}
}
