<?php

namespace App\Mcp\Tools;

use App\Actions\Container\Data\ContainerData;
use App\Enums\ContainerType;
use App\Enums\GatewayTool;
use App\Models\Container;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ListContainers->value)]
#[Description('List the projects, sprints and lists you can see, with their ids. Tasks live in these containers. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListContainers extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(['project', 'sprint', 'list'])->description('Only this kind of container.'),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $arguments = $request->validate(['type' => ['nullable', 'string', 'in:project,sprint,list']]);
        $type = isset($arguments['type']) ? ContainerType::from($arguments['type']) : null;

        $containers = Container::query()
            ->withoutGlobalScope('stack')
            ->whereIn('id', $this->access->allowedContainerIds())
            ->with(['statusSet.statuses', 'users'])
            ->withCount(['tasks as tasks_count', ...Container::openTaskCounts()])
            ->when($type !== null, fn ($builder) => $builder->where('type', $type->value))
            ->orderBy('name')
            ->get()
            ->map(fn (Container $container): array => ContainerData::fromModel($container)->toArray())
            ->values()
            ->all();

        return Response::structured(['containers' => $containers]);
    }
}
