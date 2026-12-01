<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\AttachProjectFile as AttachProjectFileAction;
use App\Actions\ProjectFile\Data\AttachProjectFileData;
use App\Actions\ProjectFile\GetProjectFile;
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

#[Name('attach_project_file')]
#[Description('Show a project file on one of the project\'s tasks, and optionally under one of its comments. With no task, it comes off the task it was on. It stays in the project either way.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class AttachProjectFile extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
            'task' => $schema->string()->description('A task in the file\'s project. Leave out to take the file off its task.'),
            'comment' => $schema->string()->description('A comment on that task.'),
        ];
    }

    public function handle(Request $request, AttachProjectFileAction $attachProjectFile, GetProjectFile $getProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $this->authorize('update', $file);
        $data = AttachProjectFileData::validateAndCreate(['task_public_id' => $request->get('task'), 'comment_public_id' => $request->get('comment')]);

        if ($data->task_public_id !== null) {
            $this->access->task($data->task_public_id);
        }

        $file = $attachProjectFile->handle($this->person(), $file, $data);

        return Response::structured($getProjectFile->file($file, $this->person())->toArray());
    }
}
