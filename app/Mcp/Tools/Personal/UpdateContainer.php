<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\UpdateContainer as UpdateContainerAction;
use App\Models\Container;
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

#[Name('update_container')]
#[Description('Set whether a project, sprint or list shows its done tasks when anyone opens it. Its other settings stay the same.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateContainer extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The container id.')->required(),
            'show_done_by_default' => $schema->boolean()->description('Whether done tasks show when the container is opened.')->required(),
        ];
    }

    public function handle(Request $request, UpdateContainerAction $updateContainer): ResponseFactory
    {
        $container = $this->requested($request, Container::class, 'container');
        $this->authorize('update', $container);

        $validated = $request->validate(['show_done_by_default' => ['required', 'boolean']]);

        // The action saves these fields every time, so they are sent as they are now.
        $data = UpdateContainerData::validateAndCreate([
            'name' => $container->name,
            'description' => $container->description,
            'status_set_key' => $container->statusSet->key,
            'start_date' => $container->start_date?->toDateString(),
            'end_date' => $container->end_date?->toDateString(),
            'show_done_by_default' => $validated['show_done_by_default'],
        ]);

        return Response::structured($updateContainer->handle($container, $data, $this->person())->toArray());
    }
}
