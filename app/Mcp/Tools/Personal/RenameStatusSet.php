<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Actions\StatusSet\UpdateStatusSet as UpdateStatusSetAction;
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

#[Name('rename_status_set')]
#[Description('Rename a status set. Its key stays the same.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class RenameStatusSet extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema),
            'name' => $schema->string()->required(),
        ];
    }

    public function handle(Request $request, UpdateStatusSetAction $updateStatusSet): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);

        $data = UpsertStatusSetData::validateAndCreate(['name' => $request->get('name'), 'key' => $statusSet->key]);

        return Response::structured($updateStatusSet->handle($statusSet, $data)->toArray());
    }
}
