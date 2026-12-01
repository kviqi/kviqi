<?php

namespace App\Mcp\Tools;

use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Search;
use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::SearchWorkspace->value)]
#[Description('Search tasks, containers, comments and notice board notes in this workspace by text. Returns up to 8 hits of each kind, with their ids. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SearchWorkspace extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('At least 3 characters of text, or a task id.')->required(),
        ];
    }

    public function handle(Request $request, Search $search): ResponseFactory
    {
        $arguments = $request->validate(['query' => ['required', 'string', 'min:3', 'max:200']]);

        $results = $search->handleWithin(
            $this->access->viewer(),
            new SearchQueryData(q: $arguments['query']),
            $this->access->allowedContainerIds(),
        );

        return Response::structured([
            'tasks' => $results->tasks->toArray(),
            'containers' => $results->containers->toArray(),
            'comments' => $results->comments->toArray(),
            'notes' => $results->notes->toArray(),
        ]);
    }
}
