<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\GetConversation;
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

#[Name('read_conversation')]
#[Description('Read a conversation you are in: its messages, and any approvals an agent asked for in it. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ReadConversation extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'conversation' => $schema->string()->description('The conversation id.')->required(),
        ];
    }

    public function handle(Request $request, GetConversation $getConversation): ResponseFactory
    {
        $conversation = $this->requested($request, Conversation::class, 'conversation');
        $this->authorize('view', $conversation);

        return Response::structured($getConversation->handle($this->person(), $conversation)->toArray());
    }
}
