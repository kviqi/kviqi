<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\CreateStatusSet as CreateStatusSetAction;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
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

#[Name('create_status_set')]
#[Description('Create a status set, which projects, sprints and lists can use for their statuses. It starts with an open and a done status; change them with create_status, update_status and delete_status.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateStatusSet extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'key' => $schema->string()->description('A short key. Made from the name when left out.'),
        ];
    }

    public function handle(Request $request, CreateStatusSetAction $createStatusSet): ResponseFactory
    {
        $this->authorize('manage-status-sets');

        $data = UpsertStatusSetData::validateAndCreate($request->all(['name', 'key']));

        return Response::structured($createStatusSet->handle($this->person(), $data)->toArray());
    }
}
