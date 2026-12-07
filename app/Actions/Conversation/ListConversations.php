<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListConversations
{
    public const int LIMIT = 100;

    public function __construct(
        private readonly BuildConversationData $buildConversationData,
    ) {}

    /**
     * The person's inbox: their direct conversations that have messages, and their chats and the
     * channels they are in, which show from the start even before the first message, latest
     * activity first. Chats that belong to a container are left out (`outsideContainers()`): they
     * show on its task page and Ask tab, and with their agent (`ListChats`).
     *
     * @param  bool  $withContainerChats  keep chats that belong to a container in, for picking a chat
     *                                    to send something to, such as where a routine answers
     * @return Collection<int, ConversationData>
     */
    public function handle(User $user, bool $withContainerChats = false): Collection
    {
        $conversations = $this->buildConversationData
            ->withSummary(Conversation::query()
                ->withParticipant($user)
                ->unless($withContainerChats, fn (Builder $outside) => $outside->outsideContainers()), $user)
            ->where(fn (Builder $listed) => $listed
                ->groups()
                ->orWhereHas('messages'))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        return $this->buildConversationData->summaries($conversations, $user);
    }
}
