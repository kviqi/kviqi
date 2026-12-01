<?php

namespace App\Mcp\Tools;

use App\Actions\ProjectFile\Data\ListProjectFilesData;
use App\Actions\ProjectFile\Data\ProjectFileData;
use App\Actions\ProjectFile\ListProjectFiles as ListProjectFilesAction;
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

#[Name(GatewayTool::ListProjectFiles->value)]
#[Description('A project\'s files, newest first: name, type, size, status, the summary kviqi wrote, and the task and comment it was added on. Status ready means search_project_files and read_project_file reach its text; unreadable means kviqi can\'t read that format yet, and processing that it is still reading it. '.self::FILE_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListProjectFiles extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('The id of the project, sprint or list.')->required(),
            'name' => $schema->string()->description('Only files whose name contains this.'),
            'attached_to_tasks' => $schema->boolean()->description('Only files added on a task or a comment.'),
        ];
    }

    public function handle(Request $request, ListProjectFilesAction $listProjectFiles): ResponseFactory
    {
        $project = $this->access->container($this->idArgument($request, 'project'));
        $filters = ListProjectFilesData::validateAndCreate(array_filter($request->all(['name', 'attached_to_tasks']), fn (mixed $value): bool => $value !== null));

        return Response::structured([
            'files' => $listProjectFiles->handle($project, $this->access->viewer(), $filters)->map(fn (ProjectFileData $file): array => $file->toArray())->all(),
        ]);
    }
}
