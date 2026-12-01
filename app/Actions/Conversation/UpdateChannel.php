<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\EnsureChannelNameAvailable;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class UpdateChannel
{
    public function __construct(
        private readonly EnsureChannelNameAvailable $ensureChannelNameAvailable,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Change a channel's name, description and visibility. It is not activity, so the channel
     * keeps its place in the inbox. Making a channel private leaves everyone in it; it only stops
     * others from finding and joining it.
     *
     * @throws AuthorizationException when the person is neither the channel's creator nor a stack admin
     * @throws ValidationException when the conversation is not a channel, or another channel has the name
     */
    public function handle(User $person, Conversation $channel, ChannelData $data): Conversation
    {
        if (! $channel->isChannel()) {
            throw ValidationException::withMessages([
                'name' => ['Only a channel has a name, a description and a visibility.'],
            ]);
        }

        if (! $channel->isManageableBy($person)) {
            throw new AuthorizationException('Only the channel\'s creator and stack admins can change it.');
        }

        $this->ensureChannelNameAvailable->handle((int) $channel->stack_id, $data->name, $channel->id);

        try {
            Conversation::withoutTimestamps(fn () => $channel->update([
                'title' => $data->name,
                'description' => $data->description,
                'visibility' => $data->visibility,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw $this->ensureChannelNameAvailable->taken();
        }

        $this->broadcastConversationChange->handle($channel);

        return $channel;
    }
}
