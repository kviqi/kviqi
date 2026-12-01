<?php

namespace App\Actions\Container;

use App\Enums\ConversationKind;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Collection;

class ListLinkableChannels
{
    /**
     * The channels the person is in that belong to no project yet, by name, to pick one for a
     * project's Chat tab.
     *
     * @return Collection<int, array{public_id: string, name: string}>
     */
    public function handle(User $person): Collection
    {
        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $person->stack_id)
            ->where('kind', ConversationKind::Channel->value)
            ->whereNull('container_id')
            ->withParticipant($person)
            ->orderByRaw('lower(title)')
            ->get(['public_id', 'title'])
            ->map(fn (Conversation $channel): array => ['public_id' => $channel->public_id, 'name' => (string) $channel->title])
            ->toBase();
    }
}
