<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The subtasks an agent proposes under its run's task, through the `propose_subtasks` tool.
 */
#[TypeScript]
class ProposeSubtasksData extends Data
{
    public const int MAX_SUBTASKS = 10;

    /**
     * @param  array<int, ProposedSubtaskData>  $subtasks
     */
    public function __construct(
        #[DataCollectionOf(ProposedSubtaskData::class)]
        public readonly array $subtasks,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'subtasks' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.self::MAX_SUBTASKS],
        ];
    }
}
