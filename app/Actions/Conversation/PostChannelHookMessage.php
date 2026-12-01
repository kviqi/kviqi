<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\PostChannelHookMessageData;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Models\ConversationIntegration;
use Illuminate\Database\Eloquent\Builder;

class PostChannelHookMessage
{
    public function __construct(
        private readonly PostConversationMessage $postConversationMessage,
    ) {}

    /**
     * The tool a key belongs to, when the key is one in use and its conversation is still a
     * channel. Keys are found by their sha256 hash, never compared as text.
     */
    public function findTool(string $key): ?ConversationIntegration
    {
        if (! str_starts_with($key, ConversationIntegration::KEY_PREFIX)) {
            return null;
        }

        $tool = ConversationIntegration::query()
            ->with(['user', 'conversation' => fn ($conversation) => $conversation->withoutGlobalScope('stack')])
            ->where('token_hash', ConversationIntegration::hash($key))
            ->first();

        if ($tool === null || $tool->conversation === null || ! $tool->conversation->isChannel() || $tool->user === null || ! $tool->user->isIntegration()) {
            return null;
        }

        return $tool;
    }

    /**
     * Post a tool's message to its channel as the tool's user. It counts as unread for everyone
     * in the channel, and never starts an agent: only a person's reply does. When the tool was
     * last used is kept to the minute, so a busy tool does not write it on every post.
     */
    public function handle(ConversationIntegration $tool, PostChannelHookMessageData $data): void
    {
        $now = now();

        ConversationIntegration::withoutTimestamps(fn () => ConversationIntegration::query()
            ->whereKey($tool->id)
            ->where(fn (Builder $stale) => $stale
                ->whereNull('last_used_at')
                ->orWhere('last_used_at', '<', $now->copy()->subMinute()))
            ->update(['last_used_at' => $now]));

        $this->postConversationMessage->handle($tool->conversation, $tool->user, $data->text);
    }
}
