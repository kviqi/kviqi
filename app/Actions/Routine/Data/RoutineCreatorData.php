<?php

namespace App\Actions\Routine\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent run that proposed a routine, which its owner approved: the agent's name, and where
 * it was proposed, a conversation or a task, to link to.
 */
#[TypeScript]
class RoutineCreatorData extends Data
{
    public function __construct(
        public readonly string $agent_name,
        public readonly ?string $conversation_public_id,
        public readonly ?string $task_public_id,
    ) {}
}
