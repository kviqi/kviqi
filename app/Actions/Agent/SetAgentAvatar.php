<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\SetAgentAvatarData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiAgent;

class SetAgentAvatar
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Give an agent an emoji picture, or clear it so it shows its initial again.
     *
     * The picture lives on the agent's user, so every place that shows a user shows it.
     */
    public function handle(AiAgent $agent, SetAgentAvatarData $data): void
    {
        $agent->user()->update(['avatar_emoji' => $data->avatar_emoji]);

        $this->broadcastStackChange->forStackId($agent->stack_id, 'agent_identity', $agent->public_id);
    }
}
