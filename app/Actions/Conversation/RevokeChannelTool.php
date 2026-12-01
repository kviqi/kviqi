<?php

namespace App\Actions\Conversation;

use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RevokeChannelTool
{
    /**
     * Revoke a tool's key by deleting it from the channel. Its user and the messages it posted
     * stay. Only the channel's creator and stack admins may.
     *
     * @throws AuthorizationException when the person is neither the channel's creator nor a stack admin
     * @throws ModelNotFoundException when the channel has no tool with this public id
     */
    public function handle(User $person, Conversation $channel, string $toolPublicId): void
    {
        if (! $channel->isManageableBy($person)) {
            throw new AuthorizationException('Only the channel\'s creator and stack admins can revoke tools.');
        }

        ConversationIntegration::query()
            ->where('conversation_id', $channel->id)
            ->where('public_id', $toolPublicId)
            ->firstOrFail()
            ->delete();
    }
}
