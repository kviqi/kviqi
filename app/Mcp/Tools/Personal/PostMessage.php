<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\Data\DirectMessageData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\StartDirectMessage;
use App\Models\Conversation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('post_message')]
#[Description('Send a message as yourself: in a conversation you are in, to another person in your workspace by email, or to one of your own or a shared agent by its id, which opens your direct messages with them. A message in a direct conversation with an agent starts that agent. People see it straight away.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class PostMessage extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'conversation' => $schema->string()->description('The conversation id. Give this, to_email or to_agent.'),
            'to_email' => $schema->string()->description('A person to message directly.'),
            'to_agent' => $schema->string()->description('The id of one of your own or a shared agent, to message it directly.'),
            'body' => $schema->string()->description('The message, in Markdown.')->required(),
        ];
    }

    public function handle(Request $request, ReplyToConversation $replyToConversation, StartDirectMessage $startDirectMessage): ResponseFactory
    {
        $data = ReplyToConversationData::validateAndCreate(['body' => $request->get('body')]);
        $conversation = $this->conversation($request, $startDirectMessage);
        $this->authorize('reply', $conversation);

        return Response::structured($replyToConversation->handle($this->person(), $conversation, $data)->toArray());
    }

    /**
     * @throws ValidationException when no conversation, person or agent is given, or the agent is not one you can use
     */
    private function conversation(Request $request, StartDirectMessage $startDirectMessage): Conversation
    {
        $conversationId = $request->get('conversation');

        if (is_string($conversationId)) {
            return $this->find(Conversation::class, $conversationId, 'conversation');
        }

        if (! is_string($request->get('to_email')) && ! is_string($request->get('to_agent'))) {
            throw ValidationException::withMessages(['conversation' => ['Give a conversation id, to_email or to_agent.']]);
        }

        $this->authorize('startDirectMessage', Conversation::class);

        return $startDirectMessage->handleData($this->person(), DirectMessageData::validateAndCreate([
            'email' => $request->get('to_email'),
            'agent_public_id' => $request->get('to_agent'),
        ]));
    }
}
