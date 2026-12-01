<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A status change an agent proposes, through the `change_task_status` tool. The status is
 * a status's name or key, in the status set of the task's container.
 */
#[TypeScript]
class ProposeTaskStatusChangeData extends Data
{
    public function __construct(
        public readonly string $task,
        public readonly string $status,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'task' => ['bail', 'required', 'string', 'max:32'],
            'status' => ['bail', 'required', 'string', 'max:255'],
        ];
    }
}
