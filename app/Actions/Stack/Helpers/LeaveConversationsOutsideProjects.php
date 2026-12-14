<?php

namespace App\Actions\Stack\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Conversation\Helpers\RemovePersonFromConversation;
use App\Models\Conversation;
use App\Models\User;

/**
 * Take someone who just became a guest out of every chat and channel that doesn't belong to a
 * project they are a member of, as leaving would; group chats outside any project go too.
 *
 * Direct conversations stay, on purpose: a direct conversation belongs to both people, and
 * leaving it would take the history from the other person too. The guest can keep talking
 * there, but can't start a new one with someone outside their projects (`User::scopeKnownTo`).
 * To cut them off fully, remove them from the stack. Decided on the task (hcvwyga6wy): a
 * member becoming a guest is rare, so their direct messages are kept.
 */
class LeaveConversationsOutsideProjects
{
    public function __construct(
        private readonly RemovePersonFromConversation $removePersonFromConversation,
        private readonly ContainerViewer $containerViewer,
    ) {}

    public function handle(User $guest): void
    {
        Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $guest->stack_id)
            ->groups()
            // Not `withParticipant()`: it already hides these chats from a guest.
            ->whereHas('participants', fn ($participants) => $participants->where('user_id', $guest->id))
            ->whereDoesntHave('container', fn ($containers) => $this->containerViewer->restrict($containers, $guest))
            ->get()
            ->each(fn (Conversation $conversation) => $this->removePersonFromConversation->handle($guest, $conversation));
    }
}
