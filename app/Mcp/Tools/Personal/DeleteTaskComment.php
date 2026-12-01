<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\TaskComment\DeleteTaskComment as DeleteTaskCommentAction;
use App\Models\TaskComment;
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

#[Name('delete_task_comment')]
#[Description('Delete a comment you may delete, such as your own. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteTaskComment extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()->description('The comment id.')->required(),
        ];
    }

    public function handle(Request $request, DeleteTaskCommentAction $deleteTaskComment): ResponseFactory
    {
        $comment = $this->requested($request, TaskComment::class, 'comment');
        $this->authorize('delete', $comment);

        $deleteTaskComment->handle($comment);

        return Response::structured(['deleted' => $comment->public_id]);
    }
}
