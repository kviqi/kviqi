<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\UploadProjectFileVersion as UploadProjectFileVersionAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('upload_project_file_version')]
#[Description('Upload a new version of a project file. kviqi reads it again, so its summary and search follow the new version; the older versions stay, to download.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class UploadProjectFileVersion extends PersonalTool
{
    use ProjectFileContents;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
            ...$this->contentsSchema($schema),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function handle(Request $request, UploadProjectFileVersionAction $uploadProjectFileVersion, GetProjectFile $getProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $this->authorize('update', $file);
        [$contents, $mimeType] = $this->contents($request);

        $file = $uploadProjectFileVersion->handle($this->person(), $file, $contents, $mimeType);

        return Response::structured($getProjectFile->file($file, $this->person())->toArray());
    }
}
