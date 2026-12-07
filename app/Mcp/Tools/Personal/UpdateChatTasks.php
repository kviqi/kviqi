<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Data\UpdateChatTasksData;
use App\Actions\Conversation\UpdateChatTasks as UpdateChatTasksAction;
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

#[Name('update_chat_tasks')]
#[Description('Change the tasks a chat you started is about: add tasks you can see, take others away, or both, at most '.StartTasksChatData::MAX_TASKS.' in all. The agent\'s next answer in the chat sees the tasks as they are then. Returns the tasks the chat is about now.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateChatTasks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'conversation' => $schema->string()->description('The chat\'s conversation id.')->required(),
            'add' => $schema->array()->items($schema->string())->max(StartTasksChatData::MAX_TASKS)->description('Ids of tasks to add.'),
            'remove' => $schema->array()->items($schema->string())->max(StartTasksChatData::MAX_TASKS)->description('Ids of tasks to take away.'),
        ];
    }

    public function handle(Request $request, UpdateChatTasksAction $updateChatTasks): ResponseFactory
    {
        $conversation = $this->requested($request, Conversation::class, 'conversation');
        $this->authorize('updateTasks', $conversation);

        $data = UpdateChatTasksData::validateAndCreate(array_filter([
            'add' => $request->get('add'),
            'remove' => $request->get('remove'),
        ], fn (mixed $value): bool => $value !== null));

        return Response::structured(['tasks' => $updateChatTasks->handle($this->person(), $conversation, $data)->toArray()]);
    }
}
