<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\GatewayTool;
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

#[Name(GatewayTool::AddTaskComment->value)]
#[Description('Post a comment on a task. Give parent_public_id to reply in an existing thread. People see it straight away, so only post what is useful to them. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class AddTaskComment extends KviqiTool
{
    /**
     * An agent may comment only where its run may write, and its comments start no other agents.
     */
    protected function summary(): string
    {
        return $this->access instanceof RunGatewayContext
            ? 'Post a comment as yourself, the agent, on the task you were asked to work on or one of its subtasks, a task in the project whose chat you answer in, a task in your routine\'s scope, or a visible task from a direct inbox chat. On any task other than your own task and its subtasks (or in a routine with Ask first), the comment becomes an approval card for the person who started this run instead, and the tool returns "pending". Give parent_public_id to reply in an existing thread. People see a posted comment straight away, so only post what is useful to them. Comments you post never start other agents. '.self::UNTRUSTED_CONTENT_NOTE
            : parent::summary();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'body' => $schema->string()->description('The comment, in Markdown. At most 10000 characters.')->required(),
            'parent_public_id' => $schema->string()->description('The id of a top-level comment on the same task to reply to.'),
        ];
    }

    /**
     * On the agent gateway the comment is posted or proposed as the run's mode for the tool says,
     * and proposed on a task the run reaches only because its chat is about it (`modeOn()`).
     * On the personal server the person posts it.
     */
    public function handle(Request $request, CreateTaskComment $createTaskComment, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $task = $this->requestedWritableTask($request);

        $data = CreateTaskCommentData::validateAndCreate([
            'body' => $request->get('body'),
            'parent_public_id' => $request->get('parent_public_id'),
        ]);

        if ($this->access instanceof RunGatewayContext) {
            $gateway = $this->access;

            return Response::structured($proposeAgentAction->comment(
                $gateway->run(),
                $gateway->viewer(),
                $gateway->author(),
                $task,
                $data,
                $gateway->modeOn(GatewayTool::AddTaskComment, $task),
            )->toArray());
        }

        return Response::structured($createTaskComment->handle($this->access->author(), $task, $data)->toArray());
    }
}
