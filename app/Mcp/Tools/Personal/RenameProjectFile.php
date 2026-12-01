<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\Data\RenameProjectFileData;
use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\RenameProjectFile as RenameProjectFileAction;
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

#[Name('rename_project_file')]
#[Description('Rename a project file.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class RenameProjectFile extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
            'name' => $schema->string()->description('The new name, with its extension.')->required(),
        ];
    }

    public function handle(Request $request, RenameProjectFileAction $renameProjectFile, GetProjectFile $getProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $this->authorize('update', $file);

        $file = $renameProjectFile->handle($file, RenameProjectFileData::validateAndCreate(['name' => $request->get('name')]));

        return Response::structured($getProjectFile->file($file, $this->person())->toArray());
    }
}
