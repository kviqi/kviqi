<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\ListConversations as ListConversationsAction;
use App\Models\Conversation;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_conversations')]
#[Description('Your inbox and chats: messages from your agents, direct messages, group chats and channels you are in, newest first, with unread counts. Chats that belong to a project, sprint or list are left out: list them with list_chats. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListConversations extends PersonalTool
{
    public function handle(ListConversationsAction $listConversations): ResponseFactory
    {
        $this->authorize('viewAny', Conversation::class);

        return Response::structured(['conversations' => $listConversations->handle($this->person())->toArray()]);
    }
}
