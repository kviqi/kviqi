<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Models\AiAgent;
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

#[Name('assign_task')]
#[Description('Set who works on a task: people by email, and your agents by id (list_agents). It replaces the current assignees, so include anyone who should stay. Assigning an agent starts it on the task, and removing one stops it.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class AssignTask extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'assignee_emails' => $schema->array()->items($schema->string())->description('People, by email.'),
            'agent_ids' => $schema->array()->items($schema->string())->description('Agents you may use, by id.'),
            'plan_first' => $schema->boolean()->description('For the coding agents you newly assign: true has them plan the task with you in its comments before they write code (you then start the work with start_agent_work), false has them start straight away. Leave out for each agent\'s own setting.'),
        ];
    }

    public function handle(Request $request, SyncTaskAssignees $syncTaskAssignees): ResponseFactory
    {
        $arguments = $request->validate([
            'assignee_emails' => ['nullable', 'array', 'max:50'],
            'assignee_emails.*' => ['string', 'email'],
            'agent_ids' => ['nullable', 'array', 'max:20'],
            'agent_ids.*' => ['string', 'max:32'],
            'plan_first' => ['nullable', 'boolean'],
        ]);

        $task = $this->requestedTask($request);
        $this->authorize('update', $task);

        $data = SyncTaskAssigneesData::validateAndCreate([
            'container_public_id' => $task->container()->withoutGlobalScope('stack')->value('public_id'),
            'assignee_emails' => [...($arguments['assignee_emails'] ?? []), ...$this->agentEmails($arguments['agent_ids'] ?? [])],
            'plan_first' => $arguments['plan_first'] ?? null,
        ]);

        return Response::structured($syncTaskAssignees->handle($task, $data, $this->person())->toArray());
    }

    /**
     * The agents' own users' emails. Which agents the person may newly assign is the
     * action's rule, as in the task sheet.
     *
     * @param  list<string>  $agentIds
     * @return list<string>
     *
     * @throws ValidationException when one of them is not an agent in the stack
     */
    private function agentEmails(array $agentIds): array
    {
        if ($agentIds === []) {
            return [];
        }

        $emails = AiAgent::query()
            ->whereIn('public_id', $agentIds)
            ->with('user')
            ->get()
            ->map(fn (AiAgent $agent): ?string => $agent->user?->email)
            ->filter()
            ->values();

        if ($emails->count() !== count(array_unique($agentIds))) {
            throw ValidationException::withMessages(['agent_ids' => ['One or more agents were not found.']]);
        }

        return array_values($emails->all());
    }
}
