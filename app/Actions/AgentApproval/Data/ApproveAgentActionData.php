<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Approving an agent's proposal. "Create tasks" sends nothing and creates the tasks as proposed.
 * "Edit first" sends `tasks`, the requester's own edited list for a `create_tasks` approval:
 * titles and descriptions changed, and tasks left out, but never more than were proposed.
 * `ApproveAgentAction` checks the kind and the count against the stored action.
 */
#[TypeScript]
class ApproveAgentActionData extends Data
{
    /**
     * @param  array<int, ProposedSubtaskData>|null  $tasks
     */
    public function __construct(
        #[DataCollectionOf(ProposedSubtaskData::class)]
        public readonly ?array $tasks = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'tasks' => ['bail', 'nullable', 'array', 'list', 'min:1', 'max:'.ProposeTasksData::MAX_TASKS],
        ];
    }
}
