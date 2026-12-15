<?php

namespace App\Mcp\Tools;

use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ListTasks->value)]
#[Description('List tasks you can see, in board order, 25 a page. Give a container id to list one project, sprint or list. Use search_workspace to find tasks by text. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTasks extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('A container id.'),
            'page' => $schema->integer()->description('The page, from 1.'),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $arguments = $request->validate([
            'container' => ['nullable', 'string', 'max:32'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $container = isset($arguments['container']) ? $this->access->container($arguments['container']) : null;

        $tasks = $this->access->reachableTasks()
            ->when($container !== null, fn ($query) => $query->where(function ($inContainer) use ($container): void {
                $inContainer
                    ->where('container_id', $container->id)
                    ->orWhereHas('secondaryPlacements', fn ($placements) => $placements->where('container_id', $container->id));
            }))
            ->orderBy('sort_order')
            ->paginate(25, page: $arguments['page'] ?? null);

        return Response::structured([
            'tasks' => $this->access->taskPayloads(new Collection($tasks->items())),
            'page' => $tasks->currentPage(),
            'last_page' => $tasks->lastPage(),
            'total' => $tasks->total(),
        ]);
    }
}
