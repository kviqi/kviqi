<?php

namespace App\Mcp\Tools;

use App\Actions\ProjectFile\GetProjectFile as GetProjectFileAction;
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

#[Name(GatewayTool::GetProjectFile->value)]
#[Description('One project file: its details, the summary kviqi wrote, its versions, and how many numbered parts (chunk_count) its text has, to read with read_project_file. '.self::FILE_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetProjectFile extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id, from list_project_files or search_project_files.')->required(),
        ];
    }

    public function handle(Request $request, GetProjectFileAction $getProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));

        return Response::structured($getProjectFile->handle($file, $this->access->viewer())->toArray());
    }
}
