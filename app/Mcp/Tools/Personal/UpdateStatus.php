<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Actions\StatusSet\UpdateStatus as UpdateStatusAction;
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

#[Name('update_status')]
#[Description('Rename a status, recolor it or change its type. Only the fields you give change. Its key stays the same.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateStatus extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema, withStatus: true),
            'name' => $schema->string(),
            ...$this->statusFieldsSchema($schema),
        ];
    }

    public function handle(Request $request, UpdateStatusAction $updateStatus): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);
        $status = $this->requestedStatus($request, $statusSet);

        $data = UpsertStatusData::validateAndCreate([
            'name' => $request->get('name', $status->name),
            'type' => $request->get('type', $status->type->value),
            'color' => $request->get('color', $status->color),
            'sort_order' => $status->sort_order,
        ]);

        return Response::structured($updateStatus->handle($status, $data)->toArray());
    }
}
