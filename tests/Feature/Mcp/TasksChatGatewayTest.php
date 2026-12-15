<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\Helpers\BuildAgentApprovalData;
use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentRunPurpose;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationMessageKind;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\AddTaskComment;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\ProposeTaskChanges;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\Team;
use App\Models\User;
use Laravel\Mcp\Server\Testing\TestResponse as McpTestResponse;

/**
 * A member's run of Frank in a chat they started about two tasks: "Pick a database" in the
 * project they are invited to, and "Book the venue" in another project they are invited to. The
 * first project also has a task the chat is not about. Bo is a member of the first project; Eve
 * is in the stack but not in it. Statuses are named Todo and Done.
 *
 * @param  array<string, mixed>  $runAttributes
 * @return array<string, mixed>
 */
function tasksChatGatewayFixture(array $runAttributes = []): array
{
    $fixture = agentGatewayFixture(['task_id' => null, ...$runAttributes]);
    $fixture['open']->update(['name' => 'Todo']);
    $fixture['done']->update(['name' => 'Done']);
    $fixture['task']->update(['type' => TaskType::Task, 'priority' => null, 'due_date' => null]);
    $fixture['sibling'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Not in the chat']);

    $fixture['far'] = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
    $fixture['far']['open']->update(['name' => 'Todo']);
    $fixture['far']['done']->update(['name' => 'Done']);
    $fixture['farTask'] = Task::factory()->for($fixture['far']['container'])->for($fixture['far']['open'], 'status')
        ->create(['title' => 'Book the venue', 'type' => TaskType::Task, 'priority' => null, 'due_date' => null]);

    $fixture['bo'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Bo']);
    $fixture['container']->users()->attach($fixture['bo']);
    $fixture['eve'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Eve']);

    $fixture['chat'] = Conversation::factory()->chat($fixture['requester'], $fixture['agent']->user)->create();
    $fixture['chat']->attachedTasks()->attach([$fixture['task']->id, $fixture['farTask']->id]);
    $fixture['run']->update(['conversation_id' => $fixture['chat']->id]);
    actForGatewayRun($fixture);

    return $fixture;
}

/**
 * @param  list<array<string, mixed>>  $changes
 */
function proposeTaskChanges(array $changes): McpTestResponse
{
    return AgentGatewayServer::tool(ProposeTaskChanges::class, ['changes' => $changes]);
}

/**
 * @param  array<string, mixed>  $fixture
 */
function proposedTaskChanges(array $fixture): AiApproval
{
    return AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
}

describe('what a run in a chat about tasks reaches', function (): void {
    it('reads the tasks its chat is about, and the other tasks of their projects', function (): void {
        $fixture = tasksChatGatewayFixture();

        foreach (['task', 'farTask', 'sibling'] as $task) {
            AgentGatewayServer::tool(GetTask::class, ['task' => $fixture[$task]->public_id])->assertOk();
        }
    });

    it('does not read an invited project of the requester that none of the tasks is in', function (): void {
        $fixture = tasksChatGatewayFixture();
        $unrelated = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $task = Task::factory()->for($unrelated['container'])->for($unrelated['open'], 'status')->create();

        AgentGatewayServer::tool(GetTask::class, ['task' => $task->public_id])->assertHasErrors(['is visible to this run']);
    });

    it('does not read a task the chat is about once the requester can no longer see it', function (): void {
        $fixture = tasksChatGatewayFixture();
        $fixture['far']['container']->users()->detach($fixture['requester']);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['farTask']->public_id])->assertHasErrors(['is visible to this run']);
    });

    it('proposes its comments on the tasks its chat is about and their subtasks, posting none yet', function (): void {
        $fixture = tasksChatGatewayFixture();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $fixture['task']->id]);

        foreach ([$fixture['task'], $fixture['farTask'], $subtask] as $task) {
            AgentGatewayServer::tool(AddTaskComment::class, ['task' => $task->public_id, 'body' => 'On it.'])
                ->assertOk()
                ->assertStructuredContentPath('status', 'pending');
        }

        expect(TaskComment::query()->whereIn('task_id', [$fixture['task']->id, $fixture['farTask']->id, $subtask->id])->exists())->toBeFalse();
        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->where('kind', AgentApprovalKind::AddTaskComment->value)->get()->map(fn (AiApproval $approval): ?int => $approval->taskId())->all())
            ->toEqualCanonicalizing([$fixture['task']->id, $fixture['farTask']->id, $subtask->id]);
    });

    it('posts a proposed comment on a task its chat is about once approved', function (): void {
        $fixture = tasksChatGatewayFixture();
        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['farTask']->public_id, 'body' => 'Booked?'])->assertOk();

        app(ApproveAgentAction::class)->handle($fixture['requester'], AiApproval::query()->where('run_id', $fixture['run']->id)->sole());

        expect(TaskComment::query()->where('task_id', $fixture['farTask']->id)->sole()->body)->toBe('Booked?');
    });

    it('does not write on a task it only reads', function (): void {
        $fixture = tasksChatGatewayFixture();

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['sibling']->public_id, 'body' => 'Hello.'])
            ->assertHasErrors(['is visible to this run']);

        expect(TaskComment::query()->where('task_id', $fixture['sibling']->id)->exists())->toBeFalse();
    });

    it('still writes on its own task', function (): void {
        $fixture = tasksChatGatewayFixture();
        $fixture['run']->update(['task_id' => $fixture['sibling']->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['sibling']->public_id, 'body' => 'Mine.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');
        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['farTask']->public_id, 'body' => 'Also.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        expect(TaskComment::query()->where('task_id', $fixture['sibling']->id)->sole()->body)->toBe('Mine.');
        expect(TaskComment::query()->where('task_id', $fixture['farTask']->id)->exists())->toBeFalse();
    });

    it('may not save files in the projects it reaches only for the tasks', function (): void {
        $fixture = tasksChatGatewayFixture();
        $run = $fixture['run']->fresh();

        expect($run->attachedTaskIds())->toEqualCanonicalizing([$fixture['task']->id, $fixture['farTask']->id]);
        expect($run->ownContainerIds())->toContain($fixture['container']->id, $fixture['far']['container']->id);
        expect($run->writableContainerIds())->toBe([]);
    });

    it('leaves out a deleted task', function (): void {
        $fixture = tasksChatGatewayFixture();
        $fixture['farTask']->delete();

        expect($fixture['run']->fresh()->attachedTaskIds())->toBe([$fixture['task']->id]);
    });

    it('keeps a routine\'s run to its scope', function (): void {
        $fixture = tasksChatGatewayFixture();
        $scope = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $inScope = Task::factory()->for($scope['container'])->for($scope['open'], 'status')->create();
        $fixture['run']->update([
            'tool_modes' => [GatewayTool::AddTaskComment->value => RoutinePermission::DoIt->value],
            'scope_container_id' => $scope['container']->id,
        ]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Hi'])
            ->assertHasErrors(['is visible to this run']);
        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $inScope->public_id, 'body' => 'Hi'])->assertOk();
    });
});

describe('propose_task_changes', function (): void {
    it('stores one pending approval with only the fields that change, and changes nothing yet', function (): void {
        $fixture = tasksChatGatewayFixture();

        $response = proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'done', 'priority' => 'high', 'due_date' => '2026-12-24', 'assignee' => $fixture['bo']->email, 'type' => 'bug'],
            ['task' => $fixture['farTask']->public_id, 'status' => 'Done', 'priority' => 'none', 'due_date' => 'none', 'assignee' => 'none', 'type' => 'task'],
        ]);

        $approval = proposedTaskChanges($fixture);
        expect($approval->kind)->toBe(AgentApprovalKind::UpdateTasks);
        expect($approval->status)->toBe(AgentApprovalStatus::Pending);
        expect($approval->task_id)->toBeNull();
        expect($approval->action)->toEqual(['changes' => [
            [
                'task' => ['id' => $fixture['task']->id, 'public_id' => $fixture['task']->public_id, 'title' => 'Pick a database'],
                'fields' => [
                    ['field' => 'type', 'from' => 'Task', 'to' => 'Bug', 'value' => 'bug'],
                    ['field' => 'priority', 'from' => null, 'to' => 'High', 'value' => 'high'],
                    ['field' => 'due_date', 'from' => null, 'to' => '2026-12-24', 'value' => '2026-12-24'],
                    ['field' => 'assignee', 'from' => null, 'to' => 'Bo', 'value' => $fixture['bo']->id],
                    ['field' => 'status', 'from' => 'Todo', 'to' => 'Done', 'value' => $fixture['done']->id],
                ],
            ],
            [
                'task' => ['id' => $fixture['farTask']->id, 'public_id' => $fixture['farTask']->public_id, 'title' => 'Book the venue'],
                'fields' => [
                    ['field' => 'status', 'from' => $fixture['far']['open']->name, 'to' => $fixture['far']['done']->name, 'value' => $fixture['far']['done']->id],
                ],
            ],
        ]]);
        expect($approval->action_hash)->toBe(app(CanonicalAgentAction::class)->hash($approval->action));
        $message = ConversationMessage::query()->where('approval_id', $approval->id)->sole();
        expect($message->kind)->toBe(ConversationMessageKind::Approval);
        expect($message->conversation_id)->toBe($fixture['chat']->id);
        expect($message->body)->toBe('Proposed changing 2 tasks');
        $task = $fixture['task']->fresh();
        expect($task->status_id)->toBe($fixture['open']->id);
        expect($task->priority)->toBeNull();
        expect($task->assignees()->exists())->toBeFalse();
        $response->assertOk()
            ->assertStructuredContentPath('status', 'pending')
            ->assertStructuredContentPath('approval_id', $approval->public_id);
    });

    it('takes an agent as the assignee, and a status by key', function (): void {
        $fixture = tasksChatGatewayFixture();

        proposeTaskChanges([['task' => $fixture['task']->public_id, 'assignee' => $fixture['agent']->user->name, 'status' => $fixture['done']->key]])->assertOk();

        expect(collect(proposedTaskChanges($fixture)->action['changes'][0]['fields'])->pluck('value', 'field')->all())->toBe([
            'assignee' => $fixture['agent']->user_id,
            'status' => $fixture['done']->id,
        ]);
    });

    it('refuses a proposal it cannot make, without storing anything', function (Closure $changes, string $error): void {
        $fixture = tasksChatGatewayFixture();

        proposeTaskChanges($changes($fixture))->assertHasErrors([$error]);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    })->with([
        'a task with nothing to change' => [
            fn (array $fixture): array => [
                ['task' => $fixture['farTask']->public_id, 'status' => 'Done'],
                ['task' => $fixture['task']->public_id, 'status' => 'Todo', 'priority' => 'none', 'type' => 'task'],
            ],
            'Nothing would change on "Pick a database"',
        ],
        'a task named twice' => [
            fn (array $fixture): array => [
                ['task' => $fixture['task']->public_id, 'status' => 'Done'],
                ['task' => $fixture['task']->public_id, 'priority' => 'high'],
            ],
            'Name each task once',
        ],
        'a task it may only read' => [
            fn (array $fixture): array => [['task' => $fixture['sibling']->public_id, 'status' => 'Done']],
            'is visible to this run',
        ],
        'a person outside the project' => [
            fn (array $fixture): array => [['task' => $fixture['task']->public_id, 'assignee' => 'Eve']],
            'Eve is not a member of',
        ],
        'no one by that name' => [
            fn (array $fixture): array => [['task' => $fixture['task']->public_id, 'assignee' => 'Nobody Here']],
            'No one called "Nobody Here"',
        ],
        'an unknown status' => [
            fn (array $fixture): array => [['task' => $fixture['task']->public_id, 'status' => 'Shipped']],
            'There is no status "Shipped" for "Pick a database". Use one of: Todo, Done.',
        ],
        'a date that does not exist' => [
            fn (array $fixture): array => [['task' => $fixture['task']->public_id, 'due_date' => '2026-02-30']],
            '"2026-02-30" is not a date',
        ],
        'an unknown priority' => [
            fn (array $fixture): array => [['task' => $fixture['task']->public_id, 'priority' => 'asap']],
            'priority',
        ],
        'no changes' => [
            fn (array $fixture): array => [],
            'changes',
        ],
        'too many tasks' => [
            fn (array $fixture): array => array_fill(0, 21, ['task' => $fixture['task']->public_id, 'status' => 'Done']),
            'changes',
        ],
    ]);

    it('refuses a name two people share', function (): void {
        $fixture = tasksChatGatewayFixture();
        $twin = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Bo']);
        $fixture['container']->users()->attach($twin);

        proposeTaskChanges([['task' => $fixture['task']->public_id, 'assignee' => 'bo']])->assertHasErrors(['More than one person is called "bo"']);
    });

    it('counts once toward the run\'s proposals, however many tasks it changes', function (): void {
        $fixture = tasksChatGatewayFixture();
        AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->count(ProposeAgentAction::MAX_PER_RUN - 1)->create();

        proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'Done'],
            ['task' => $fixture['farTask']->public_id, 'status' => 'Done'],
        ])->assertOk();
        proposeTaskChanges([['task' => $fixture['task']->public_id, 'priority' => 'high']])->assertHasErrors(['is the most it can propose']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->count())->toBe(ProposeAgentAction::MAX_PER_RUN);
    });

    it('asks first by default, and is off for planning runs', function (): void {
        expect(GatewayTool::ProposeTaskChanges->defaultMode())->toBe(RoutinePermission::AskFirst);
        expect(AiRun::factory()->make(['purpose' => AgentRunPurpose::Plan])->toolMode(GatewayTool::ProposeTaskChanges))->toBe(RoutinePermission::Off);

        $fixture = tasksChatGatewayFixture(['purpose' => AgentRunPurpose::Plan]);

        proposeTaskChanges([['task' => $fixture['task']->public_id, 'status' => 'Done']])->assertHasErrors();

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('still asks first for a run whose grant says Do it', function (): void {
        $fixture = tasksChatGatewayFixture();
        $fixture['run']->update([
            'tool_modes' => [GatewayTool::ProposeTaskChanges->value => RoutinePermission::DoIt->value],
            'scope_container_id' => $fixture['container']->id,
        ]);
        actForGatewayRun($fixture);

        expect($fixture['run']->fresh()->toolMode(GatewayTool::ProposeTaskChanges))->toBe(RoutinePermission::AskFirst);

        proposeTaskChanges([['task' => $fixture['sibling']->public_id, 'status' => 'Done', 'priority' => 'urgent']])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        $sibling = $fixture['sibling']->fresh();
        expect($sibling->status_id)->toBe($fixture['open']->id);
        expect($sibling->priority)->not->toBe(TaskPriority::Urgent);
        expect(proposedTaskChanges($fixture)->status)->toBe(AgentApprovalStatus::Pending);
    });
});

describe('deciding proposed task changes', function (): void {
    it('applies every field to every task when approved, and says so in the chat', function (): void {
        $fixture = tasksChatGatewayFixture();
        $fixture['farTask']->assignees()->attach($fixture['requester']);
        proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'Done', 'priority' => 'high', 'due_date' => '2026-12-24', 'assignee' => 'Bo', 'type' => 'bug'],
            ['task' => $fixture['farTask']->public_id, 'assignee' => 'none'],
        ])->assertOk();

        $result = app(ApproveAgentAction::class)->handle($fixture['requester'], proposedTaskChanges($fixture));

        $approval = proposedTaskChanges($fixture);
        expect($approval->status)->toBe(AgentApprovalStatus::Approved);
        expect($approval->result_message)->toBe('Changed 2 tasks');
        $task = $fixture['task']->fresh();
        expect($task->status_id)->toBe($fixture['done']->id);
        expect($task->priority)->toBe(TaskPriority::High);
        expect($task->due_date->toDateString())->toBe('2026-12-24');
        expect($task->type)->toBe(TaskType::Bug);
        expect($task->assignees()->pluck('users.id')->all())->toBe([$fixture['bo']->id]);
        expect($fixture['farTask']->fresh()->assignees()->exists())->toBeFalse();
        expect($fixture['chat']->messages()->where('kind', '!=', ConversationMessageKind::Approval->value)->latest('id')->value('body'))->toBe('Done: changed 2 tasks.');
        expect($result->task_changes)->toHaveCount(2);
        expect($result->task_changes[0]->task->public_id)->toBe($fixture['task']->public_id);
        expect(collect($result->task_changes[0]->changes)->map->toArray()->all())->toBe([
            ['field' => 'type', 'from' => 'Task', 'to' => 'Bug'],
            ['field' => 'priority', 'from' => null, 'to' => 'High'],
            ['field' => 'due_date', 'from' => null, 'to' => '2026-12-24'],
            ['field' => 'assignee', 'from' => null, 'to' => 'Bo'],
            ['field' => 'status', 'from' => 'Todo', 'to' => 'Done'],
        ]);
        expect(collect($result->task_changes[1]->changes)->map->toArray()->all())->toBe([
            ['field' => 'assignee', 'from' => $fixture['requester']->name, 'to' => null],
        ]);
    });

    it('names the one task it changed', function (): void {
        $fixture = tasksChatGatewayFixture();
        proposeTaskChanges([['task' => $fixture['task']->public_id, 'priority' => 'low']])->assertOk();

        expect(ConversationMessage::query()->where('approval_id', proposedTaskChanges($fixture)->id)->sole()->body)->toBe('Proposed changing "Pick a database"');

        $approval = app(ApproveAgentAction::class)->handle($fixture['requester'], proposedTaskChanges($fixture));

        expect(proposedTaskChanges($fixture)->result_message)->toBe('Changed "Pick a database"');
        expect($fixture['chat']->messages()->latest('id')->value('body'))->toBe('Done: changed "Pick a database".');
        expect($approval->status)->toBe(AgentApprovalStatus::Approved);
    });

    it('changes none of the tasks when one of them can no longer be changed', function (Closure $break, string $reason): void {
        $fixture = tasksChatGatewayFixture();
        proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'Done', 'priority' => 'high'],
            ['task' => $fixture['farTask']->public_id, 'priority' => 'urgent', 'assignee' => $fixture['requester']->email],
        ])->assertOk();
        $break($fixture);

        app(ApproveAgentAction::class)->handle($fixture['requester'], proposedTaskChanges($fixture));

        $approval = proposedTaskChanges($fixture);
        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toContain($reason);
        $task = $fixture['task']->fresh();
        expect($task->status_id)->toBe($fixture['open']->id);
        expect($task->priority)->toBeNull();
        expect(Task::withTrashed()->find($fixture['farTask']->id)->priority)->toBeNull();
    })->with([
        'it was deleted' => [fn (array $fixture) => $fixture['farTask']->delete(), '"Book the venue" no longer exists.'],
        'the approver left its project' => [fn (array $fixture) => $fixture['far']['container']->users()->detach($fixture['requester']), 'You can no longer change "Book the venue".'],
    ]);

    it('assigns a task the requester sees only through a placement there, without naming its hidden project', function (): void {
        $fixture = tasksChatGatewayFixture();
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $hidden['container']->update(['name' => 'Secret launch']);
        $placed = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create(['title' => 'Print flyers']);
        TaskContainerPlacement::factory()->for($placed)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $fixture['chat']->attachedTasks()->attach($placed);

        proposeTaskChanges([['task' => $placed->public_id, 'assignee' => 'Eve']])
            ->assertHasErrors(['Eve is not a member of the project or list "Print flyers" is in, so they can\'t be assigned it.']);

        proposeTaskChanges([['task' => $placed->public_id, 'assignee' => 'Bo']])->assertOk();
        app(ApproveAgentAction::class)->handle($fixture['requester'], proposedTaskChanges($fixture));

        expect(proposedTaskChanges($fixture)->status)->toBe(AgentApprovalStatus::Approved);
        expect($placed->fresh()->assignees()->pluck('users.id')->all())->toBe([$fixture['bo']->id]);
    });

    it('changes nothing when declined, and says so in the chat', function (): void {
        $fixture = tasksChatGatewayFixture();
        proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'Done'],
            ['task' => $fixture['farTask']->public_id, 'priority' => 'high'],
        ])->assertOk();

        $result = app(DenyAgentAction::class)->handle($fixture['requester'], proposedTaskChanges($fixture));

        expect($result->status)->toBe(AgentApprovalStatus::Denied);
        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
        expect($fixture['farTask']->fresh()->priority)->toBeNull();
        expect($fixture['chat']->messages()->latest('id')->value('body'))->toBe('Denied: changing 2 tasks.');
    });

    it('links each task on the card only for a viewer who can still see it', function (): void {
        $fixture = tasksChatGatewayFixture();
        proposeTaskChanges([
            ['task' => $fixture['task']->public_id, 'status' => 'Done'],
            ['task' => $fixture['farTask']->public_id, 'priority' => 'high'],
        ])->assertOk();
        $fixture['far']['container']->users()->detach($fixture['requester']);

        $card = app(BuildAgentApprovalData::class)->handle(proposedTaskChanges($fixture), $fixture['requester'], null);

        expect($card->task_changes[0]->task->public_id)->toBe($fixture['task']->public_id);
        expect($card->task_changes[1]->task)->toBeNull();
        expect($card->task_changes[1]->task_title)->toBe('Book the venue');
        expect(collect($card->task_changes[1]->changes)->map->toArray()->all())->toBe([
            ['field' => 'priority', 'from' => null, 'to' => 'High'],
        ]);
    });

    it('proposes and applies title, description, roi, estimate, sprint points, team, tags, multiple assignees and stakeholders', function (): void {
        $fixture = tasksChatGatewayFixture();
        $team = Team::factory()->for($fixture['stack'])->create(['key' => 'backend', 'name' => 'Backend']);
        $tagGlobal = Tag::factory()->for($fixture['stack'])->create(['container_id' => null, 'name' => 'Urgent', 'normalized_name' => 'urgent']);
        $tagLocal = Tag::factory()->for($fixture['stack'])->for($fixture['container'])->create(['name' => 'Launch', 'normalized_name' => 'launch']);
        $otherMember = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Clara']);
        $fixture['container']->users()->attach($otherMember);

        proposeTaskChanges([[
            'task' => $fixture['task']->public_id,
            'title' => 'Container default done filter',
            'description' => "## Goal\nLet each container choose default visible done statuses.",
            'roi' => 'high',
            'time_estimate_minutes' => 90,
            'sprint_points' => 5,
            'team' => 'Backend',
            'tags' => ['urgent', $tagLocal->public_id],
            'assignees' => ['Bo', 'Clara'],
            'stakeholders' => ['Eve'],
        ]])->assertOk();

        $approval = proposedTaskChanges($fixture);
        app(ApproveAgentAction::class)->handle($fixture['requester'], $approval);

        $updated = $fixture['task']->fresh(['team', 'tags', 'assignees', 'stakeholders']);
        expect($updated->title)->toBe('Container default done filter');
        expect($updated->description)->toBe("## Goal\nLet each container choose default visible done statuses.");
        expect($updated->roi)->toBe(TaskRoi::High);
        expect($updated->time_estimate_minutes)->toBe(90);
        expect($updated->sprint_points)->toBe(5);
        expect($updated->team_id)->toBe($team->id);
        expect($updated->tags->pluck('id')->all())->toEqualCanonicalizing([$tagGlobal->id, $tagLocal->id]);
        expect($updated->assignees->pluck('id')->all())->toEqualCanonicalizing([$fixture['bo']->id, $otherMember->id]);
        expect($updated->stakeholders->pluck('id')->all())->toEqualCanonicalizing([$fixture['eve']->id]);

        // Clearing nullable fields and lists works cleanly too.
        proposeTaskChanges([[
            'task' => $fixture['task']->public_id,
            'description' => 'none',
            'roi' => 'none',
            'time_estimate_minutes' => 0,
            'sprint_points' => -1,
            'team' => 'none',
            'tags' => [],
            'assignees' => [],
            'stakeholders' => [],
        ]])->assertOk();

        $clearApproval = AiApproval::query()->where('run_id', $fixture['run']->id)->latest('id')->firstOrFail();
        app(ApproveAgentAction::class)->handle($fixture['requester'], $clearApproval);

        $cleared = $fixture['task']->fresh(['tags', 'assignees', 'stakeholders']);
        expect($cleared->description)->toBeNull();
        expect($cleared->roi)->toBeNull();
        expect($cleared->time_estimate_minutes)->toBeNull();
        expect($cleared->sprint_points)->toBeNull();
        expect($cleared->team_id)->toBeNull();
        expect($cleared->tags)->toBeEmpty();
        expect($cleared->assignees)->toBeEmpty();
        expect($cleared->stakeholders)->toBeEmpty();
    });

    it('rejects unknown tags, unknown teams, and setting both assignee and assignees', function (): void {
        $fixture = tasksChatGatewayFixture();
        Tag::factory()->for($fixture['stack'])->for($fixture['container'])->create(['name' => 'Frontend', 'normalized_name' => 'frontend']);
        Team::factory()->for($fixture['stack'])->create(['key' => 'design', 'name' => 'Design']);

        proposeTaskChanges([['task' => $fixture['task']->public_id, 'tags' => ['Nonexistent']]])
            ->assertHasErrors(['Available tags: Frontend.']);
        proposeTaskChanges([['task' => $fixture['task']->public_id, 'team' => 'Ghost']])
            ->assertHasErrors(['Available teams: Design.']);
        proposeTaskChanges([['task' => $fixture['task']->public_id, 'assignee' => 'Bo', 'assignees' => ['Bo']]])
            ->assertHasErrors(['not both']);
    });
});
