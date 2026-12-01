<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks an agent proposes in a container, through the `propose_tasks` tool. Each task has
 * the same shape and limits as a proposed subtask.
 */
#[TypeScript]
class ProposeTasksData extends Data
{
    public const int MAX_TASKS = 10;

    /**
     * @param  array<int, ProposedSubtaskData>  $tasks
     */
    public function __construct(
        #[DataCollectionOf(ProposedSubtaskData::class)]
        public readonly array $tasks,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'tasks' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.self::MAX_TASKS],
        ];
    }
}
