<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\DeleteStatusSet as DeleteStatusSetAction;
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

#[Name('delete_status_set')]
#[Description('Delete a status set that no project, sprint or list uses. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteStatusSet extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema),
        ];
    }

    public function handle(Request $request, DeleteStatusSetAction $deleteStatusSet): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);

        $deleteStatusSet->handle($statusSet);

        return Response::structured(['deleted' => $statusSet->key]);
    }
}
