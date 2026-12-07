<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\Data\ListChatsData;
use App\Actions\Conversation\ListChats as ListChatsAction;
use App\Models\Conversation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_chats')]
#[Description('Your private chats with agents, newest first, with unread counts, the project, sprint or list each belongs to, and how many tasks it is about. Give a container id or an agent id to list only those chats. Unlike list_conversations, it includes chats that belong to a container. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListChats extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('A project, sprint or list id.'),
            'agent' => $schema->string()->description('An agent id (list_agents).'),
        ];
    }

    public function handle(Request $request, ListChatsAction $listChats): ResponseFactory
    {
        $this->authorize('viewAny', Conversation::class);

        $data = ListChatsData::validateAndCreate([
            'container_public_id' => $request->get('container'),
            'agent_public_id' => $request->get('agent'),
        ]);

        if ($data->container_public_id !== null) {
            $this->access->container($data->container_public_id);
        }

        return Response::structured(['chats' => $listChats->handleData($this->person(), $data)->toArray()]);
    }
}
