<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\DeleteStatus as DeleteStatusAction;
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

#[Name('delete_status')]
#[Description('Delete a status from a status set, for every project, sprint and list that uses the set. No task may be in it: move them out first with change_task_status. A set keeps at least one open and one done status. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteStatus extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema, withStatus: true),
        ];
    }

    public function handle(Request $request, DeleteStatusAction $deleteStatus): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);
        $status = $this->requestedStatus($request, $statusSet);

        $deleteStatus->handle($status);

        return Response::structured(['deleted' => $status->key]);
    }
}
