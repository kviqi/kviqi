<?php

namespace App\Actions\Routine\Data;

use App\Enums\AgentRunStatus;
use App\Enums\RoutineHistoryKind;
use App\Enums\RoutineMissReason;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry in a routine's history: a run, with its answer, or a missed time. `at` is when the
 * run was queued, or when the missed time was due. The answer and error are shown to the owner
 * only, since the run saw what they see, and so are `conversation_public_id` and `task_public_id`,
 * where the run answered: its conversation (the inbox or a chat), or the task it commented on.
 * `miss_reason` says why a missed time was skipped. Open a run in full with its `run_public_id`.
 */
#[TypeScript]
class RoutineRunData extends Data
{
    /**
     * How many of a run's emails its history entry lists.
     */
    public const int MAX_EMAILS = 10;

    /**
     * @param  array<int, RoutineEmailData>  $emails  the latest `MAX_EMAILS` emails the run sent or proposed, oldest first
     * @param  int  $email_count  how many it sent or proposed in all
     */
    public function __construct(
        public readonly RoutineHistoryKind $kind,
        public readonly string $at,
        public readonly ?string $run_public_id = null,
        public readonly ?AgentRunStatus $status = null,
        public readonly ?string $finished_at = null,
        public readonly ?string $answer = null,
        public readonly ?string $error_code = null,
        public readonly ?float $cost_usd = null,
        public readonly ?string $conversation_public_id = null,
        public readonly ?string $task_public_id = null,
        public readonly ?RoutineMissReason $miss_reason = null,
        #[DataCollectionOf(RoutineEmailData::class)]
        public readonly array $emails = [],
        public readonly int $email_count = 0,
    ) {}
}
