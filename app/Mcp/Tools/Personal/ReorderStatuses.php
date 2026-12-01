<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\Data\ReorderStatusesData;
use App\Actions\StatusSet\ReorderStatuses as ReorderStatusesAction;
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

#[Name('reorder_statuses')]
#[Description('Put a status set\'s statuses in order, grouped by type: open, then active, then closed, then done. Give every status key of the set exactly once; moving a key to another group changes its type. open and done may not be empty.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ReorderStatuses extends StatusSetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->statusSetSchema($schema),
            ...collect(StatusType::cases())->mapWithKeys(fn (StatusType $type): array => [
                $type->value => $schema->array()->items($schema->string())->description('Status keys, in order.')->required(),
            ])->all(),
        ];
    }

    public function handle(Request $request, ReorderStatusesAction $reorderStatuses): ResponseFactory
    {
        $statusSet = $this->requestedStatusSet($request);

        $data = ReorderStatusesData::validateAndCreate($request->all(array_column(StatusType::cases(), 'value')));

        return Response::structured($reorderStatuses->handle($statusSet, $data)->toArray());
    }
}
