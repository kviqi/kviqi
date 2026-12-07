<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changes an agent proposes to several tasks at once, through the `propose_task_changes`
 * tool: one entry per task, each task once.
 */
#[TypeScript]
class ProposeTaskChangesData extends Data
{
    public const int MAX_TASKS = 20;

    /**
     * @param  array<int, ProposedTaskChangeData>  $changes
     */
    public function __construct(
        #[DataCollectionOf(ProposedTaskChangeData::class)]
        public readonly array $changes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'changes' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.self::MAX_TASKS],
        ];
    }
}
