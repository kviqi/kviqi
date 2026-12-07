<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\BulkUpdateTasks as BulkUpdateTasksAction;
use App\Actions\Task\Data\BulkUpdateTasksData;
use App\Enums\BulkTaskChange;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('bulk_update_tasks')]
#[Description('Make one change to up to 200 tasks of one container at once: their status (a status key of that container, see get_container), type, assignees (people by email, your agents by id) to add or remove, due date, priority or points (null clears it), tags (by id, see get_task) to add or remove, move them to another container, or also add them to another container. Either every task changes or none does. It returns how many tasks changed.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class BulkUpdateTasks extends PersonalTool
{
    /**
     * The fields null clears, so they are passed on only when given.
     */
    private const array CLEARABLE_FIELDS = ['due_date', 'priority', 'points'];

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The id of the container the tasks are in. A task placed there as well as in its own project gets that placement\'s status.')->required(),
            'tasks' => $schema->array()->items($schema->string())->description('The task ids.')->required(),
            'change' => $schema->string()->enum(array_column(BulkTaskChange::cases(), 'value'))->description('What to change. Then give only the field for it.')->required(),
            'status_key' => $schema->string()->description('For status.'),
            'type' => $schema->string()->enum(['task', 'bug', 'idea', 'notes'])->description('For type.'),
            'add_assignee_emails' => $schema->array()->items($schema->string())->description('For assignees: people to add, by email.'),
            'remove_assignee_emails' => $schema->array()->items($schema->string())->description('For assignees: people to remove, by email.'),
            'add_agent_ids' => $schema->array()->items($schema->string())->description('For assignees: agents to add, by id (list_agents). Assigning an agent starts it on each task.'),
            'remove_agent_ids' => $schema->array()->items($schema->string())->description('For assignees: agents to remove, by id. Removing one stops it.'),
            'due_date' => $schema->string()->description('For due_date: YYYY-MM-DD, or null to clear it.'),
            'priority' => $schema->string()->enum(['low', 'medium', 'high', 'urgent'])->description('For priority, or null to clear it.'),
            'add_tags' => $schema->array()->items($schema->string())->description('For tags: tag ids to add.'),
            'remove_tags' => $schema->array()->items($schema->string())->description('For tags: tag ids to remove.'),
            'points' => $schema->integer()->description('For points, or null to clear them.'),
            'target_container' => $schema->string()->description('For move and add_to_container: the container id.'),
        ];
    }

    public function handle(Request $request, BulkUpdateTasksAction $bulkUpdateTasks): ResponseFactory
    {
        $arguments = $request->validate([
            'add_assignee_emails' => ['nullable', 'array', 'max:50'],
            'remove_assignee_emails' => ['nullable', 'array', 'max:50'],
            'add_tags' => ['nullable', 'array', 'max:50'],
            'remove_tags' => ['nullable', 'array', 'max:50'],
            'add_agent_ids' => ['nullable', 'array', 'max:20'],
            'add_agent_ids.*' => ['string', 'max:32'],
            'remove_agent_ids' => ['nullable', 'array', 'max:20'],
            'remove_agent_ids.*' => ['string', 'max:32'],
        ]);

        $data = BulkUpdateTasksData::validateAndCreate([
            ...array_filter([
                'container_public_id' => $request->get('container'),
                'task_public_ids' => $request->get('tasks'),
                'change' => $request->get('change'),
                'status_key' => $request->get('status_key'),
                'type' => $request->get('type'),
                'add_assignee_emails' => [...($arguments['add_assignee_emails'] ?? []), ...$this->agentEmails($arguments['add_agent_ids'] ?? [], 'add_agent_ids')],
                'remove_assignee_emails' => [...($arguments['remove_assignee_emails'] ?? []), ...$this->agentEmails($arguments['remove_agent_ids'] ?? [], 'remove_agent_ids')],
                'add_tag_public_ids' => $arguments['add_tags'] ?? [],
                'remove_tag_public_ids' => $arguments['remove_tags'] ?? [],
                'target_container_public_id' => $request->get('target_container'),
            ], fn (mixed $value): bool => $value !== null),
            ...Arr::only($request->all(), self::CLEARABLE_FIELDS),
        ]);

        return Response::structured($bulkUpdateTasks->handle($data, $this->person())->toArray());
    }
}
