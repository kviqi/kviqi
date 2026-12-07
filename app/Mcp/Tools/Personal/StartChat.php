<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Actions\Conversation\StartChat as StartChatAction;
use App\Models\Conversation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('start_chat')]
#[Description('Start a new private chat with one of your own or a shared agent. Give a project, sprint or list id to start it in that container, where it shows with the container\'s tasks and the agent can reach them, and task ids for the tasks it is about, at most '.StartTasksChatData::MAX_TASKS.'. A first message starts the agent: read its answer with read_conversation, reply with post_message, and change the tasks with update_chat_tasks.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class StartChat extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('The agent id (list_agents).')->required(),
            'body' => $schema->string()->description('Your first message, in Markdown. Without it the chat starts empty.'),
            'title' => $schema->string()->description('The chat\'s title. Defaults to the first message, shortened, or the agent\'s name.'),
            'container' => $schema->string()->description('A project, sprint or list id, for a chat in that container.'),
            'tasks' => $schema->array()->items($schema->string())->max(StartTasksChatData::MAX_TASKS)->description('Ids of the tasks the chat is about.'),
        ];
    }

    public function handle(Request $request, StartChatAction $startChat, BuildConversationData $buildConversationData): ResponseFactory
    {
        $this->authorize('startChat', Conversation::class);

        $data = StartChatData::validateAndCreate(array_filter([
            'agent_public_id' => $request->get('agent'),
            'title' => $request->get('title'),
            'body' => $request->get('body'),
            'container_public_id' => $request->get('container'),
            'task_public_ids' => $request->get('tasks'),
        ], fn (mixed $value): bool => $value !== null));

        $conversation = $startChat->handle($this->person(), $data);

        return Response::structured($buildConversationData->summaryOf($conversation, $this->person())->toArray());
    }
}
