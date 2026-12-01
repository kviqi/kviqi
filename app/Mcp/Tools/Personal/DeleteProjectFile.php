<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\DeleteProjectFile as DeleteProjectFileAction;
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

#[Name('delete_project_file')]
#[Description('Delete a project file you added, or any as a stack admin. It leaves the project and its search straight away, with all its versions. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteProjectFile extends PersonalTool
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

    public function handle(Request $request, DeleteProjectFileAction $deleteProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $this->authorize('delete', $file);

        $deleteProjectFile->handle($file);

        return Response::structured(['deleted' => $file->public_id]);
    }
}
