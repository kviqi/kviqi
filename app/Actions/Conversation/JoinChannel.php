<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Enums\ConversationKind;
use App\Enums\ConversationVisibility;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class JoinChannel
{
    public function __construct(
        private readonly AddParticipants $addParticipants,
    ) {}

    /**
     * Join a public channel in the person's stack. What was posted before counts as read, so
     * joining does not bring a backlog of unread messages. Joining one they are already in changes
     * nothing. A private channel, or one in another stack, is not found, so it gives nothing away.
     *
     * @throws ModelNotFoundException when no public channel in the person's stack has this public id
     */
    public function handle(User $person, string $channelPublicId): Conversation
    {
        $channel = Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $channelPublicId)
            ->where('stack_id', $person->stack_id)
            ->where('kind', ConversationKind::Channel->value)
            ->where('visibility', ConversationVisibility::Public->value)
            ->unless($person->seesWholeStack(), fn ($channels) => $channels->whereHas(
                'container',
                fn ($containers) => app(ContainerViewer::class)->restrict($containers, $person),
            ))
            ->firstOrFail();

        $this->addParticipants->handle($channel, [(int) $person->id], markEarlierMessagesRead: true);

        return $channel;
    }
}
