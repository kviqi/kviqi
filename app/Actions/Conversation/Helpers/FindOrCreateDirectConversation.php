<?php

namespace App\Actions\Conversation\Helpers;

use App\Enums\ConversationKind;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FindOrCreateDirectConversation
{
    public function __construct(
        private readonly GenerateConversationPublicId $generateConversationPublicId,
        private readonly AddParticipants $addParticipants,
    ) {}

    /**
     * The one conversation between two users, such as a person and one of their agents, or two
     * people, created on first use. Safe when two callers race: the pair key is unique, and so is each participant.
     * Both participants are always ensured, so a half-written conversation heals itself.
     */
    public function handle(User $person, User $other): Conversation
    {
        return DB::transaction(function () use ($person, $other): Conversation {
            $conversation = Conversation::query()
                ->withoutGlobalScope('stack')
                ->createOrFirst(
                    ['pair_key' => Conversation::pairKey($person, $other)],
                    [
                        'public_id' => $this->generateConversationPublicId->handle(),
                        'stack_id' => $person->stack_id,
                        'kind' => ConversationKind::Direct,
                    ],
                );

            $this->addParticipants->insert($conversation, [(int) $person->id, (int) $other->id]);

            return $conversation;
        });
    }
}
