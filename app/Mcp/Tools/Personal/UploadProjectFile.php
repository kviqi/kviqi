<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\UploadProjectFile as UploadProjectFileAction;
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

#[Name('upload_project_file')]
#[Description('Add a file to a project, or to a task (and one of its comments), which puts it in the task\'s project. kviqi then reads it: a moment later it has a summary and, for text formats, is searchable with search_project_files. Give the content as text, or as base64 for any other file.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class UploadProjectFile extends PersonalTool
{
    use ProjectFileContents;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The file name, with its extension, such as notes.md.')->required(),
            'project' => $schema->string()->description('The project to add it to: the id of a project, sprint or list. Give this or task.'),
            'task' => $schema->string()->description('The task to add it on.'),
            'comment' => $schema->string()->description('A comment on that task to add it under.'),
            ...$this->contentsSchema($schema),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function handle(Request $request, UploadProjectFileAction $uploadProjectFile, GetProjectFile $getProjectFile): ResponseFactory
    {
        $arguments = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project' => ['nullable', 'string', 'max:32', 'required_without:task'],
            'task' => ['nullable', 'string', 'max:32'],
            'comment' => ['nullable', 'string', 'max:32'],
        ]);
        $target = ($arguments['task'] ?? null) !== null
            ? $this->access->task($arguments['task'])
            : $this->access->container($arguments['project']);
        [$contents, $mimeType] = $this->contents($request);

        $file = $uploadProjectFile->handle($this->person(), $target, $contents, $arguments['name'], $mimeType, $arguments['comment'] ?? null);

        return Response::structured($getProjectFile->file($file, $this->person())->toArray());
    }
}
