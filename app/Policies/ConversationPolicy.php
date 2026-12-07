<?php

namespace App\Policies;

use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;

/**
 * Conversations are private to their participants. Route binding already hides a conversation
 * from everyone else, platform admins included, so the `Gate::before` bypass never reaches one
 * its admin is not in. The actions still refuse to rename or leave a direct conversation, and
 * check who may manage a chat or channel again with `Conversation::isManageableBy()`.
 */
class ConversationPolicy
{
    /**
     * A person in a stack has an inbox.
     */
    public function viewAny(User $user): bool
    {
        return $this->isPersonInStack($user);
    }

    /**
     * Only participants can see a conversation.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    /**
     * Only people reply in the inbox. Agents send messages through the tool gateway, and tools
     * through their channel's webhook.
     */
    public function reply(User $user, Conversation $conversation): bool
    {
        return $user->isPerson() && $conversation->hasParticipant($user);
    }

    /**
     * Only people in a stack start chats. `StartChat` checks the agent is one they can use.
     */
    public function startChat(User $user): bool
    {
        return $this->isPersonInStack($user);
    }

    /**
     * Any person in a stack can message another person in it directly.
     */
    public function startDirectMessage(User $user): bool
    {
        return $this->isPersonInStack($user);
    }

    /**
     * Any person in a stack can create a channel.
     */
    public function createChannel(User $user): bool
    {
        return $this->isPersonInStack($user);
    }

    /**
     * Any person in a stack can browse its public channels and join them.
     */
    public function browseChannels(User $user): bool
    {
        return $this->isPersonInStack($user);
    }

    /**
     * A person in a chat can rename it. A channel changes its name with `updateChannel`, and a
     * direct conversation has no title.
     */
    public function rename(User $user, Conversation $conversation): bool
    {
        return $conversation->isChat() && $this->isPersonInGroup($user, $conversation);
    }

    /**
     * Only the person who started a chat can change the tasks it is about. `UpdateChatTasks`
     * checks each task added is one they can see.
     */
    public function updateTasks(User $user, Conversation $conversation): bool
    {
        return $conversation->isChat()
            && $this->isPersonInGroup($user, $conversation)
            && (int) $conversation->created_by === (int) $user->id;
    }

    /**
     * A person in a chat or channel can leave it. A direct conversation is where an agent reaches
     * them, so it stays.
     */
    public function leave(User $user, Conversation $conversation): bool
    {
        return $this->isPersonInGroup($user, $conversation);
    }

    /**
     * Any person in a chat or channel can add people from the stack to it.
     */
    public function addMembers(User $user, Conversation $conversation): bool
    {
        return $this->isPersonInGroup($user, $conversation);
    }

    /**
     * Only the creator and stack admins can remove people. Everyone can leave.
     */
    public function removeMember(User $user, Conversation $conversation): bool
    {
        return $this->isPersonInGroup($user, $conversation) && $conversation->isManageableBy($user);
    }

    /**
     * Any person in a chat or channel can add their own agents. `AddConversationAgent` checks the
     * agent is one they can use.
     */
    public function addAgent(User $user, Conversation $conversation): bool
    {
        return $this->isPersonInGroup($user, $conversation);
    }

    /**
     * An agent's owner, the creator and stack admins can remove it.
     */
    public function removeAgent(User $user, Conversation $conversation, AiAgent $agent): bool
    {
        return $this->isPersonInGroup($user, $conversation)
            && ((int) $agent->owner_user_id === (int) $user->id || $conversation->isManageableBy($user));
    }

    /**
     * The creator and stack admins can rename a channel, change its description, and switch it
     * between public and private.
     */
    public function updateChannel(User $user, Conversation $conversation): bool
    {
        return $this->managesChannel($user, $conversation);
    }

    /**
     * The creator and stack admins can connect, list and revoke a channel's tools.
     */
    public function manageTools(User $user, Conversation $conversation): bool
    {
        return $this->managesChannel($user, $conversation);
    }

    private function managesChannel(User $user, Conversation $conversation): bool
    {
        return $conversation->isChannel() && $this->isPersonInGroup($user, $conversation) && $conversation->isManageableBy($user);
    }

    private function isPersonInGroup(User $user, Conversation $conversation): bool
    {
        return $conversation->isGroup() && $user->isPerson() && $conversation->hasParticipant($user);
    }

    private function isPersonInStack(User $user): bool
    {
        return $user->hasStack() && $user->isPerson();
    }
}
