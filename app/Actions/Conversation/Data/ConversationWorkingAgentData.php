<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent answering in a conversation right now, so the thread names the agent that is
 * actually working, not just the first one in it.
 */
#[TypeScript]
class ConversationWorkingAgentData extends Data
{
    /**
     * @param  string  $agent_public_id  the agent, as in the conversation's participants
     * @param  string|null  $run_public_id  the viewer's own run of it here, which they can stop
     * @param  bool  $is_waiting  whether its run waits for a free place on its machine
     */
    public function __construct(
        public readonly string $agent_public_id,
        public readonly ?string $run_public_id,
        public readonly bool $is_waiting,
    ) {}
}
