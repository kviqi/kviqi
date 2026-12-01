<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ChannelToolData;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use Illuminate\Support\Collection;

class ListChannelTools
{
    /**
     * The tools connected to a channel, newest first. They are few, so all of them.
     *
     * @return Collection<int, ChannelToolData>
     */
    public function handle(Conversation $channel): Collection
    {
        return ConversationIntegration::query()
            ->where('conversation_id', $channel->id)
            ->with(['user:id,name,avatar_emoji', 'creator:id,name'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (ConversationIntegration $tool): ChannelToolData => ChannelToolData::fromModel($tool))
            ->values()
            ->toBase();
    }
}
