<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\CreateStatus as CreateStatusAction;
use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Enums\StatusType;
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

#[Name('create_status')]
#[Description('Add a status (a lane on the board) to a status set, for every project, sprint and list that uses the set. Its type is active unless you give one, and it goes last among the statuses of its type; move it with reorder_statuses. Names are kept in capitals.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateStatus extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema),
            'name' => $schema->string()->required(),
            ...$this->statusFieldsSchema($schema),
            'key' => $schema->string()->description('A short key. Made from the name when left out.'),
        ];
    }

    public function handle(Request $request, CreateStatusAction $createStatus): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);

        $data = UpsertStatusData::validateAndCreate([
            'name' => $request->get('name'),
            'type' => $request->get('type', StatusType::Active->value),
            'color' => $request->get('color'),
            'key' => $request->get('key'),
            'sort_order' => $statusSet->statuses()->max('sort_order') + 1,
        ]);

        return Response::structured($createStatus->handle($statusSet, $data)->toArray());
    }
}
