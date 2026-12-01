<?php

namespace App\Mcp\Tools;

use App\Actions\Container\GetProjectBrain;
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

#[Name(GatewayTool::GetProject->value)]
#[Description('Get the status of a project (or a sprint or list) in one read, to answer how it is doing: the project, its progress (task counts, overdue, stuck and due this week, and the tasks that need attention), what changed lately, its notice board notes, its channel, its newest files with the first line of their summaries (search and read them with search_project_files and read_project_file), and its latest-changed tasks in short. Read the channel with read_project_chat, and a task in full with get_task. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetProject extends KviqiTool
{
    /** How many of the project's latest-changed tasks it gives. */
    public const int MAX_TASKS = 20;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('The id of the project, sprint or list.')->required(),
        ];
    }

    public function handle(Request $request, GetProjectBrain $getProjectBrain): ResponseFactory
    {
        $project = $this->access->container($this->idArgument($request, 'project'));

        $tasks = $this->access->reachableTasks()
            ->where('container_id', $project->id)
            ->latest('updated_at')
            ->limit(self::MAX_TASKS)
            ->get();

        return Response::structured([
            ...$getProjectBrain->handle($project, $this->access->viewer()),
            'latest_tasks' => array_map(fn (array $task): array => [
                'id' => $task['public_id'],
                'title' => $task['title'],
                'status' => $task['status']['name'] ?? null,
                'assignees' => array_column($task['assignees'], 'name'),
                'due_date' => $task['due_date'],
                'updated_at' => $task['updated_at'],
            ], $this->access->taskPayloads($tasks)),
        ]);
    }
}
