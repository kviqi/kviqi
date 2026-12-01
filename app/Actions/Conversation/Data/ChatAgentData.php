<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Agent\Data\AgentData;
use App\Actions\AgentRun\Data\AgentRunSummaryData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent the viewer can chat with, as the Chat sidebar lists it.
 */
#[TypeScript]
class ChatAgentData extends Data
{
    /**
     * @param  AgentRunSummaryData|null  $active_run  its newest run still going that the viewer may see
     * @param  string|null  $conversation_public_id  the viewer's direct conversation with it, null until they first open it
     */
    public function __construct(
        public readonly AgentData $agent,
        public readonly ?AgentRunSummaryData $active_run,
        public readonly ?string $conversation_public_id,
    ) {}
}
