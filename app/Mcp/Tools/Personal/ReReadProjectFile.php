<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\ReReadProjectFile as ReReadProjectFileAction;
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

#[Name('reread_project_file')]
#[Description('Have kviqi read a project file again: one whose reading failed, or that it couldn\'t read before the workspace had AI settings (PDFs and images need them), or to write its summary again. Its status is processing until it is done; get_project_file shows the result, and unreadable_reason why a file has no text.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ReReadProjectFile extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
        ];
    }

    public function handle(Request $request, ReReadProjectFileAction $reReadProjectFile, GetProjectFile $getProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $this->authorize('update', $file);

        return Response::structured($getProjectFile->file($reReadProjectFile->handle($file), $this->person())->toArray());
    }
}
