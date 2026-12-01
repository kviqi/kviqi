<?php

namespace App\Policies;

use App\Models\ConversationMessage;
use App\Models\User;

/**
 * What a person can do with a message in a conversation they take part in. Message routes are
 * scoped to a conversation whose binding already hides it from everyone else. Platform admins
 * pass every check through `Gate::before`, so the edit and delete actions check
 * `ConversationMessage::isEditableBy()` again themselves. Agents are never platform admins, so
 * this policy is the one place that keeps them from reacting.
 */
class ConversationMessagePolicy
{
    /**
     * Any person in the conversation can react. Agents don't react.
     */
    public function react(User $user, ConversationMessage $message): bool
    {
        return $this->isPersonInConversation($user, $message);
    }

    /**
     * People edit their own messages. Agent messages can't be edited.
     */
    public function update(User $user, ConversationMessage $message): bool
    {
        return $this->isAuthorInConversation($user, $message);
    }

    /**
     * People delete their own messages. Agent messages can't be deleted.
     */
    public function delete(User $user, ConversationMessage $message): bool
    {
        return $this->isAuthorInConversation($user, $message);
    }

    /**
     * Any person in the conversation can make a personal todo or reminder from a message.
     */
    public function createTodo(User $user, ConversationMessage $message): bool
    {
        return $user->hasStack() && $this->isPersonInConversation($user, $message);
    }

    /**
     * Any person in the conversation can make a task from any message, an agent's included.
     * The container is checked when the task is created.
     */
    public function createTask(User $user, ConversationMessage $message): bool
    {
        return $user->hasStack() && $this->isPersonInConversation($user, $message);
    }

    private function isAuthorInConversation(User $user, ConversationMessage $message): bool
    {
        return $message->isEditableBy($user) && $message->conversation->hasParticipant($user);
    }

    private function isPersonInConversation(User $user, ConversationMessage $message): bool
    {
        return $user->isPerson() && $message->conversation->hasParticipant($user);
    }
}
