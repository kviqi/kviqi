<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\StartTasksChat;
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

#[Name('ask_agent_about_tasks')]
#[Description('Start a private chat with one of your own or a shared agent about some tasks, with your question as its first message: the agent sees the tasks, answers in the chat, and can propose changes to them for you to approve. Name tasks, whole projects, sprints or lists (their open top-level tasks), or both; at most '.StartTasksChatData::MAX_TASKS.' tasks in all. Read its answer with read_conversation, and reply with post_message.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class AskAgentAboutTasks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('The agent id (list_agents).')->required(),
            'tasks' => $schema->array()->items($schema->string())->max(StartTasksChatData::MAX_TASKS)->description('Task ids.'),
            'containers' => $schema->array()->items($schema->string())->max(StartTasksChatData::MAX_CONTAINERS)->description('Project, sprint or list ids, each adding its open top-level tasks.'),
            'body' => $schema->string()->description('Your question or request, in Markdown.')->required(),
            'title' => $schema->string()->description('The chat\'s title. Defaults to how many tasks it is about and where, such as "3 tasks in Website".'),
        ];
    }

    public function handle(Request $request, StartTasksChat $startTasksChat): ResponseFactory
    {
        $this->authorize('startChat', Conversation::class);

        $data = StartTasksChatData::validateAndCreate(array_filter([
            'agent_public_id' => $request->get('agent'),
            'title' => $request->get('title'),
            'body' => $request->get('body'),
            'task_public_ids' => $request->get('tasks'),
            'container_public_ids' => $request->get('containers'),
        ], fn (mixed $value): bool => $value !== null));

        return Response::structured($startTasksChat->handle($this->person(), $data)->toArray());
    }
}
