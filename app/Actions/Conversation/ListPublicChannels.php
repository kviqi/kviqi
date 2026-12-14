<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Conversation\Data\BrowseChannelData;
use App\Enums\ConversationKind;
use App\Enums\ConversationVisibility;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

class ListPublicChannels
{
    /**
     * How many channels "Browse channels" lists.
     */
    public const int LIMIT = 200;

    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * The public channels in the person's stack, by name, each with how many people are in it and
     * whether the person is one of them. Read on the (stack_id, kind, visibility) index, with the
     * counts as subqueries. A guest only gets the channels of projects they are a member of.
     *
     * @return Collection<int, BrowseChannelData>
     */
    public function handle(User $person): Collection
    {
        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $person->stack_id)
            ->where('kind', ConversationKind::Channel->value)
            ->where('visibility', ConversationVisibility::Public->value)
            ->unless($person->seesWholeStack(), fn ($channels) => $channels->whereHas(
                'container',
                fn ($containers) => $this->containerViewer->restrict($containers, $person),
            ))
            ->withCount(['participants as people_count' => fn ($participants) => $participants->mergeConstraintsFrom(ConversationParticipant::query()->people())])
            ->withExists(['participants as joined' => fn ($participants) => $participants->where('user_id', $person->id)])
            ->orderByRaw('lower(title)')
            ->limit(self::LIMIT)
            ->get(['id', 'public_id', 'title', 'description'])
            ->map(fn (Conversation $channel): BrowseChannelData => new BrowseChannelData(
                public_id: $channel->public_id,
                name: (string) $channel->title,
                description: $channel->description,
                people_count: (int) $channel->getAttribute('people_count'),
                joined: (bool) $channel->getAttribute('joined'),
            ))
            ->values()
            ->toBase();
    }
}
