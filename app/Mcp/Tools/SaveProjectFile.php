<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\SaveProjectFileData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use App\Models\Task;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::SaveProjectFile->value)]
#[Description('Save a Markdown or text file you wrote, such as a report or meeting notes, to a project\'s files, for the person you work for: everyone on the project can then read it, and agents can search it. It goes to the project of your task (on your task, unless you name another task there), to the project whose chat you answer in, to any project the person can see when answering in their direct inbox chat, or to your routine\'s scope; nowhere else. Give file to save a new version of a Markdown or text file there instead. Names end in .md or .txt; .md is added to a name without one. At most 1 MB of text. Unless your run may save files straight away, nothing is saved until the person approves it: the tool returns "pending" with an approval id, so tell them it is waiting for their approval, not that it is saved, and carry on or end your run as normal.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class SaveProjectFile extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('The id of the project, list or sprint to save it in.')->required(),
            'name' => $schema->string()->description('The file name, such as weekly-report.md.')->required(),
            'content' => $schema->string()->description('The file\'s text, in Markdown for a .md file.')->required(),
            'task' => $schema->string()->description('A task in that project to show the file on. Your own task is used when you leave it out and it is there.'),
            'file' => $schema->string()->description('A Markdown or text file in that project to save a new version of, from list_project_files.'),
        ];
    }

    /**
     * @throws AuthorizationException when the run may not save there, or this run may not save files
     * @throws ValidationException when the name or the text doesn't fit
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $arguments = $request->validate([
            'task' => ['nullable', 'string', 'max:64'],
            'file' => ['nullable', 'string', 'max:64'],
        ]);
        $data = SaveProjectFileData::validateAndCreate(['name' => $request->get('name'), 'content' => $request->get('content')]);
        $project = $this->gateway->container($this->idArgument($request, 'project'));

        if (! $this->gateway->canSaveFileIn($project)) {
            throw new AuthorizationException("This run may not save files in {$project->name}. It saves in its task's project, the project whose chat it answers in, or its routine's scope.");
        }

        $file = ($arguments['file'] ?? null) === null ? null : $this->gateway->projectFile($arguments['file']);

        if ($file !== null && (int) $file->container_id !== (int) $project->id) {
            throw new AuthorizationException("No file {$file->public_id} is in {$project->name}.");
        }

        return $this->respond($proposeAgentAction->saveFile(
            $this->gateway->run(),
            $this->gateway->viewer(),
            $this->gateway->author(),
            $project,
            $this->task($arguments['task'] ?? null, (int) $project->id),
            $file,
            $data,
            $this->mode(),
        ));
    }

    /**
     * The named task, which must be in the project, or else the run's own task when it is there.
     *
     * @throws AuthorizationException when the named task can't be reached or isn't in the project
     */
    private function task(?string $publicId, int $projectId): ?Task
    {
        if ($publicId !== null) {
            $task = $this->gateway->task($publicId);

            return $task->isPlacedIn($projectId) ? $task : throw new AuthorizationException("The task {$publicId} isn't in that project.");
        }

        $runTask = $this->gateway->runTaskOrNull();

        return $runTask?->isPlacedIn($projectId) ? $runTask : null;
    }
}
