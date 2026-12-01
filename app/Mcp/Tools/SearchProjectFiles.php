<?php

namespace App\Mcp\Tools;

use App\Actions\ProjectFile\Data\ProjectFileSearchHitData;
use App\Actions\ProjectFile\Data\SearchProjectFilesData;
use App\Actions\ProjectFile\SearchProjectFiles as SearchProjectFilesAction;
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

#[Name(GatewayTool::SearchProjectFiles->value)]
#[Description('Search the text of project files by words, in one project or every project you can reach. It gives the best-matching parts: each with its file, the heading it is under, a context line and a snippet, and its number (chunk) to read it and the parts around it with read_project_file. Use the words the file would use. Files kviqi can\'t read yet aren\'t searched: list_project_files shows them. '.self::FILE_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SearchProjectFiles extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('The words to find.')->required(),
            'project' => $schema->string()->description('Only this project\'s files: the id of a project, sprint or list.'),
        ];
    }

    public function handle(Request $request, SearchProjectFilesAction $searchProjectFiles): ResponseFactory
    {
        $data = SearchProjectFilesData::validateAndCreate(['query' => $request->get('query'), 'container_public_id' => $request->get('project')]);
        $containerIds = $data->container_public_id === null
            ? $this->access->allowedContainerIds()
            : [(int) $this->access->container($data->container_public_id)->id];

        return Response::structured([
            'hits' => $searchProjectFiles->handle($containerIds, $data->query)->map(fn (ProjectFileSearchHitData $hit): array => $hit->toArray())->all(),
        ]);
    }
}
