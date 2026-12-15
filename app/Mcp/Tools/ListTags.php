<?php

namespace App\Mcp\Tools;

use App\Actions\Tag\Data\TagData;
use App\Enums\GatewayTool;
use App\Models\Tag;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ListTags->value)]
#[Description('List the tags available in a project, sprint or list (including stack-wide tags), with their ids and names. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTags extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The container id.')->required(),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $container = $this->access->container($this->idArgument($request, 'container'));

        $tags = Tag::query()
            ->with(['container', 'stack'])
            ->where('stack_id', $container->stack_id)
            ->where(fn ($query) => $query->whereNull('container_id')->orWhere('container_id', $container->id))
            ->orderBy('normalized_name')
            ->get()
            ->map(fn (Tag $tag): array => TagData::fromModel($tag)->toArray())
            ->values()
            ->all();

        return Response::structured(['tags' => $tags]);
    }
}
