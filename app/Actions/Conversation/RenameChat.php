<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RenameChat
{
    public function __construct(
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Give a chat a new title. Renaming is not activity, so the chat keeps its place in the inbox.
     *
     * @throws ValidationException when the conversation is a direct one, which has no title
     */
    public function handle(User $person, Conversation $conversation, RenameChatData $data): Conversation
    {
        if (! $conversation->isChat()) {
            throw ValidationException::withMessages([
                'title' => ['Only a chat can be renamed.'],
            ]);
        }

        Conversation::withoutTimestamps(fn () => $conversation->update(['title' => trim($data->title)]));

        $this->broadcastConversationChange->handle($conversation);

        return $conversation;
    }
}
