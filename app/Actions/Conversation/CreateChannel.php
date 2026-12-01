<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\EnsureChannelNameAvailable;
use App\Actions\Conversation\Helpers\GenerateConversationPublicId;
use App\Enums\ConversationKind;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateChannel
{
    public function __construct(
        private readonly EnsureChannelNameAvailable $ensureChannelNameAvailable,
        private readonly AddParticipants $addParticipants,
        private readonly GenerateConversationPublicId $generateConversationPublicId,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Create a channel in the person's stack, with them in it as its creator.
     *
     * @throws ValidationException when another channel in the stack has the name
     */
    public function handle(User $person, ChannelData $data): Conversation
    {
        $this->ensureChannelNameAvailable->handle((int) $person->stack_id, $data->name);

        try {
            $channel = DB::transaction(function () use ($person, $data): Conversation {
                $channel = Conversation::create([
                    'public_id' => $this->generateConversationPublicId->handle(),
                    'stack_id' => $person->stack_id,
                    'kind' => ConversationKind::Channel,
                    'title' => $data->name,
                    'visibility' => $data->visibility,
                    'description' => $data->description,
                    'created_by' => $person->id,
                ]);

                $this->addParticipants->insert($channel, [(int) $person->id]);

                return $channel;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->ensureChannelNameAvailable->taken();
        }

        $this->broadcastConversationChange->toPeople($channel, [(int) $person->id]);

        return $channel;
    }
}
