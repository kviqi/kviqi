<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\AgentApproval\Data\ApproveAgentActionData;
use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Data\ProposeTasksData;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\Conversation\GetConversation;
use App\Enums\AgentApprovalStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationMessageKind;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * A run of Frank on the task, for a member invited to its container, who decides its approvals.
 *
 * @return array<string, mixed>
 */
function approvalFixture(): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $fixture['container']->users()->attach($member);

        return $member;
    });
    $fixture['run'] = AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['owner']->id,
        'task_id' => $fixture['task']->id,
        'runtime_id' => $fixture['agent']->runtime_id,
    ]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function subtaskTitles(array $fixture): array
{
    return Task::query()->where('parent_task_id', $fixture['task']->id)->orderBy('sort_order')->pluck('title')->all();
}

/**
 * The bodies of the messages in the owner's conversation with Frank, oldest first.
 *
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function approvalConversationBodies(array $fixture): array
{
    $conversationId = Conversation::query()
        ->where('pair_key', Conversation::pairKey($fixture['owner'], $fixture['agent']->user))
        ->value('id');

    return ConversationMessage::query()->where('conversation_id', $conversationId)->orderBy('id')->pluck('body')->all();
}

function approveAsRequester(User $approver, AiApproval $approval): AiApproval
{
    app(ApproveAgentAction::class)->handle($approver, $approval);

    return $approval->fresh();
}

describe('ApproveAgentAction', function (): void {
    it('creates exactly the proposed subtasks as the approver and says so in the conversation', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines', 'Write it up'])->create();

        $result = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        expect(subtaskTitles($fixture))->toBe(['Compare engines', 'Write it up']);
        $approval->refresh();
        expect($approval->status)->toBe(AgentApprovalStatus::Approved);
        expect($approval->decided_by)->toBe($fixture['owner']->id);
        expect($approval->decided_at)->not->toBeNull();
        expect($approval->result_message)->toBe('Created 2 subtasks on "Pick a database"');
        expect($result->status)->toBe(AgentApprovalStatus::Approved);
        expect($result->task->public_id)->toBe($fixture['task']->public_id);
        expect($result->task_title)->toBe('Pick a database');
        expect(collect($result->subtasks)->map->toArray()->all())->toBe([
            ['title' => 'Compare engines', 'description' => null],
            ['title' => 'Write it up', 'description' => null],
        ]);
        expect(approvalConversationBodies($fixture))->toBe(['Done: created 2 subtasks on "Pick a database".']);
        $outcome = ConversationMessage::query()->where('body', 'like', 'Done:%')->latest('id')->first();
        expect($outcome->user_id)->toBe($fixture['agent']->user_id);
        expect($outcome->task_id)->toBe($fixture['task']->id);
    });

    it('moves the task to the proposed status', function (): void {
        $fixture = approvalFixture();
        $fixture['done']->update(['name' => 'Done']);
        $approval = AiApproval::factory()->forRun($fixture['run'])->changeTaskStatus($fixture['task'], $fixture['done'])->create();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['done']->id);
        expect($approval->status)->toBe(AgentApprovalStatus::Approved);
        expect($approval->result_message)->toBe('Moved "Pick a database" to Done');
        expect(approvalConversationBodies($fixture))->toBe(['Done: moved "Pick a database" to Done.']);
    });

    it('refuses an action that changed since it was proposed', function (Closure $tamper): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();
        $tamper($approval);

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toContain('no longer matches what was proposed');
        expect(subtaskTitles($fixture))->toBe([]);
    })->with([
        'the action' => [fn (AiApproval $approval) => $approval->update(['action' => [
            ...$approval->action,
            'subtasks' => [['description' => null, 'title' => 'Delete everything']],
        ]])],
        'the hash' => [fn (AiApproval $approval) => $approval->update(['action_hash' => app(CanonicalAgentAction::class)->hash(['something' => 'else'])])],
    ]);

    it('marks an expired approval as expired and runs nothing', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->lapsed()->create();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Expired);
        expect($approval->decided_by)->toBeNull();
        expect(subtaskTitles($fixture))->toBe([]);
        expect(approvalConversationBodies($fixture))->toBe([]);
    });

    it('fails with the reason when the approver can no longer change the task', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->create();
        $fixture['container']->users()->detach($fixture['owner']);

        $result = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        expect($result->task)->toBeNull();
        expect($result->task_title)->toBe('Pick a database');
        $approval->refresh();
        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toBe('You can no longer add subtasks to "Pick a database".');
        expect(subtaskTitles($fixture))->toBe([]);
        expect(approvalConversationBodies($fixture))->toBe(['Failed: You can no longer add subtasks to "Pick a database"\\.']);
    });

    it('keeps none of the subtasks when one of them can no longer be created', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines', str_repeat('a', 300)])->create();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toContain('must not be greater than 255 characters');
        expect(subtaskTitles($fixture))->toBe([]);
    });

    it('fails cleanly when the status is no longer in the task\'s status set', function (): void {
        $fixture = approvalFixture();
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $approval = AiApproval::factory()->forRun($fixture['run'])->changeTaskStatus($fixture['task'], $elsewhere['done'])->create();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toBe('That status is no longer one of "Pick a database"\'s statuses.');
        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('fails cleanly when the task was deleted', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->create();
        $fixture['task']->delete();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toBe('The task no longer exists.');
        expect(Task::withTrashed()->where('parent_task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('refuses an approval that was already decided', function (AgentApprovalStatus $status): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->decided($status)->create();

        expectValidationError(fn () => approveAsRequester($fixture['owner'], $approval), 'approval');
        expectValidationError(fn () => app(DenyAgentAction::class)->handle($fixture['owner'], $approval), 'approval');

        expect($approval->fresh()->status)->toBe($status);
        expect(subtaskTitles($fixture))->toBe([]);
    })->with([
        'approved' => [AgentApprovalStatus::Approved],
        'denied' => [AgentApprovalStatus::Denied],
    ]);
});

describe('DenyAgentAction', function (): void {
    it('records the denial, changes nothing and says so in the conversation', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines', 'Write it up'])->create();

        $result = app(DenyAgentAction::class)->handle($fixture['owner'], $approval);

        $approval->refresh();
        expect($result->status)->toBe(AgentApprovalStatus::Denied);
        expect($approval->status)->toBe(AgentApprovalStatus::Denied);
        expect($approval->decided_by)->toBe($fixture['owner']->id);
        expect(subtaskTitles($fixture))->toBe([]);
        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
        expect(approvalConversationBodies($fixture))->toBe(['Denied: 2 subtasks on "Pick a database".']);
    });
});

/**
 * Frank's run proposes tasks with these titles in the fixture's container, as `propose_tasks`
 * does, which posts the approval in the conversation the run answers in.
 *
 * @param  array<string, mixed>  $fixture
 * @param  list<string>  $titles
 */
function proposeFixtureTasks(array $fixture, array $titles = ['Book the venue', 'Send invites']): AiApproval
{
    $result = app(ProposeAgentAction::class)->tasks(
        $fixture['run'],
        $fixture['owner'],
        $fixture['agent']->user,
        $fixture['container'],
        ProposeTasksData::validateAndCreate(['tasks' => array_map(fn (string $title): array => ['title' => $title], $titles)]),
    );

    return AiApproval::query()->where('public_id', $result->approval_id)->sole();
}

/**
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function containerTaskTitles(array $fixture): array
{
    return Task::query()->where('container_id', $fixture['container']->id)->whereKeyNot($fixture['task']->id)->orderBy('id')->pluck('title')->all();
}

/**
 * @param  list<array{title: string, description?: string|null}>  $tasks
 */
function editedTasks(array $tasks): ApproveAgentActionData
{
    return new ApproveAgentActionData(tasks: array_map(fn (array $task): ProposedSubtaskData => ProposedSubtaskData::from(['description' => null, ...$task]), $tasks));
}

/**
 * Point the fixture's run at a chat between its requester and Frank.
 *
 * @param  array<string, mixed>  $fixture
 */
function approvalRunInChat(array $fixture): Conversation
{
    $chat = Conversation::factory()->chat($fixture['owner'], $fixture['agent']->user)->create();
    $fixture['run']->update(['conversation_id' => $chat->id]);

    return $chat;
}

describe('ApproveAgentAction for proposed tasks', function (): void {
    it('creates every proposed task as the approver, linked to the approval message', function (): void {
        $fixture = approvalFixture();
        $fixture['container']->update(['name' => 'Launch']);
        $approval = proposeFixtureTasks($fixture);
        $approvalMessage = ConversationMessage::query()->where('approval_id', $approval->id)->sole();

        $result = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        $created = Task::query()->where('container_id', $fixture['container']->id)->where('source_message_id', $approvalMessage->id)->orderBy('id')->get();
        expect($created->pluck('title')->all())->toBe(['Book the venue', 'Send invites']);
        $approval->refresh();
        expect($approval->status)->toBe(AgentApprovalStatus::Approved);
        expect($approval->created_task_public_ids)->toBe($created->pluck('public_id')->all());
        expect($approval->result_message)->toBe('Created 2 tasks');
        expect($result->container?->public_id)->toBe($fixture['container']->public_id);
        expect(collect($result->created_tasks)->pluck('public_id')->all())->toBe($created->pluck('public_id')->all());
        expect(approvalConversationBodies($fixture))->toBe(['Proposed 2 tasks', 'Done: created 2 tasks.']);
    });

    it('creates the approver\'s edited list instead of the proposed one', function (): void {
        $fixture = approvalFixture();
        $fixture['container']->update(['name' => 'Launch']);
        $approval = proposeFixtureTasks($fixture);

        app(ApproveAgentAction::class)->handle($fixture['owner'], $approval, editedTasks([['title' => 'Book the town hall', 'description' => 'Ask for the big room.']]));

        $created = Task::query()->where('container_id', $fixture['container']->id)->where('source_message_id', ConversationMessage::query()->where('approval_id', $approval->id)->value('id'))->sole();
        expect($created->title)->toBe('Book the town hall');
        expect($created->description)->toBe('Ask for the big room.');
        expect($approval->fresh()->result_message)->toBe('Created 1 task');
        expect(approvalConversationBodies($fixture)[1])->toBe('Done: created 1 task.');
    });

    it('refuses an edited list longer than the proposal, and leaves it pending', function (): void {
        $fixture = approvalFixture();
        $approval = proposeFixtureTasks($fixture);

        expectValidationError(fn () => app(ApproveAgentAction::class)->handle($fixture['owner'], $approval, editedTasks([['title' => 'One'], ['title' => 'Two'], ['title' => 'Three']])), 'tasks');

        expect($approval->fresh()->status)->toBe(AgentApprovalStatus::Pending);
        expect(containerTaskTitles($fixture))->toBe([]);
    });

    it('rejects an empty edited list as input', function (): void {
        expectValidationError(fn () => ApproveAgentActionData::validate(['tasks' => []]), 'tasks');
    });

    it('refuses edits for an approval that does not propose tasks', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();

        expectValidationError(fn () => app(ApproveAgentAction::class)->handle($fixture['owner'], $approval, editedTasks([['title' => 'Something else']])), 'tasks');

        expect($approval->fresh()->status)->toBe(AgentApprovalStatus::Pending);
        expect(subtaskTitles($fixture))->toBe([]);
    });

    it('still refuses an edited approval whose stored action changed', function (): void {
        $fixture = approvalFixture();
        $approval = proposeFixtureTasks($fixture);
        $approval->update(['action' => [...$approval->action, 'tasks' => [['description' => null, 'title' => 'Delete everything']]]]);

        app(ApproveAgentAction::class)->handle($fixture['owner'], $approval, editedTasks([['title' => 'Book the venue']]));

        expect($approval->fresh()->status)->toBe(AgentApprovalStatus::Failed);
        expect(containerTaskTitles($fixture))->toBe([]);
    });

    it('fails with the reason and creates nothing when the approver can no longer see the container', function (): void {
        $fixture = approvalFixture();
        $fixture['container']->update(['name' => 'Launch']);
        $approval = proposeFixtureTasks($fixture);
        $fixture['container']->users()->detach($fixture['owner']);

        $result = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        $approval->refresh();
        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toBe('You can no longer add tasks to that container.');
        expect($approval->created_task_public_ids)->toBeNull();
        expect($result->container)->toBeNull();
        expect(containerTaskTitles($fixture))->toBe([]);
    });

    it('keeps none of the tasks when one of them can no longer be created', function (): void {
        $fixture = approvalFixture();
        $approval = AiApproval::factory()->forRun($fixture['run'])->createTasks($fixture['container'], ['Book the venue', str_repeat('a', 300)])->create();

        $approval = approveAsRequester($fixture['owner'], $approval);

        expect($approval->status)->toBe(AgentApprovalStatus::Failed);
        expect($approval->result_message)->toContain('must not be greater than 255 characters');
        expect($approval->created_task_public_ids)->toBeNull();
        expect(containerTaskTitles($fixture))->toBe([]);
    });
});

describe('approvals from a chat run', function (): void {
    it('posts the outcome in the run\'s chat', function (): void {
        $fixture = approvalFixture();
        $chat = approvalRunInChat($fixture);
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();

        approveAsRequester($fixture['owner'], $approval);

        expect($chat->messages()->pluck('body')->all())->toBe(['Done: created 1 subtask on "Pick a database".']);
        expect(approvalConversationBodies($fixture))->toBe([]);
    });

    it('posts the outcome in the direct conversation once the chat is gone', function (): void {
        $fixture = approvalFixture();
        $chat = approvalRunInChat($fixture);
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();
        $chat->delete();

        approveAsRequester($fixture['owner'], $approval);

        expect(approvalConversationBodies($fixture))->toBe(['Done: created 1 subtask on "Pick a database".']);
    });

    it('posts the outcome in the direct conversation once the requester has left the chat', function (): void {
        $fixture = approvalFixture();
        $chat = approvalRunInChat($fixture);
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();
        $chat->participants()->where('user_id', $fixture['owner']->id)->delete();

        approveAsRequester($fixture['owner'], $approval);

        expect($chat->messages()->exists())->toBeFalse();
        expect(approvalConversationBodies($fixture))->toBe(['Done: created 1 subtask on "Pick a database".']);
    });
});

/**
 * The approval card in the requester's conversation with Frank, as they see it now.
 *
 * @param  array<string, mixed>  $fixture
 */
function approvalCardInConversation(array $fixture): ?AgentApprovalData
{
    $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['owner'], $fixture['agent']->user))->sole();

    return collect(app(GetConversation::class)->latestMessages($fixture['owner'], $conversation))
        ->firstWhere('kind', ConversationMessageKind::Approval)
        ?->approval;
}

describe('a create_tasks approval as its requester sees it', function (): void {
    it('lists only the created tasks the requester can still see', function (): void {
        $fixture = approvalFixture();
        $approval = proposeFixtureTasks($fixture);
        approveAsRequester($fixture['owner'], $approval);
        [$kept, $moved] = Task::query()->whereIn('public_id', $approval->fresh()->created_task_public_ids)->orderBy('id')->get()->all();
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
        $moved->update(['container_id' => $hidden['container']->id, 'status_id' => $hidden['open']->id]);

        $data = approvalCardInConversation($fixture);

        expect($data->container?->public_id)->toBe($fixture['container']->public_id);
        expect(collect($data->created_tasks)->pluck('public_id')->all())->toBe([$kept->public_id]);
        expect(collect($data->tasks)->pluck('title')->all())->toBe(['Book the venue', 'Send invites']);
    });

    it('hides the container and its tasks once the requester can no longer see it', function (): void {
        $fixture = approvalFixture();
        $fixture['container']->update(['name' => 'Launch']);
        approveAsRequester($fixture['owner'], proposeFixtureTasks($fixture));
        $fixture['container']->users()->detach($fixture['owner']);

        $data = approvalCardInConversation($fixture);

        expect($data->container)->toBeNull();
        expect($data->created_tasks)->toBe([]);
    });
});

describe('an approval in a group chat', function (): void {
    it('lets only the person who started the run decide it', function (): void {
        $fixture = approvalFixture();
        $chat = approvalRunInChat($fixture);
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        ConversationParticipant::factory()->create(['conversation_id' => $chat->id, 'user_id' => $colleague->id]);
        $approval = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->create();
        ConversationMessage::factory()->from($fixture['agent']->user, $chat)->create(['kind' => ConversationMessageKind::Approval, 'approval_id' => $approval->id]);
        $cardFor = fn (User $viewer): ?AgentApprovalData => collect(app(GetConversation::class)->latestMessages($viewer, $chat))
            ->firstWhere('kind', ConversationMessageKind::Approval)
            ?->approval;

        expect($cardFor($fixture['owner'])->can_decide)->toBeTrue();
        expect($cardFor($colleague)->can_decide)->toBeFalse();
        expect($cardFor($colleague)->requester_name)->toBe($fixture['owner']->name);
        expect(Gate::forUser($fixture['owner'])->allows('decide', $approval))->toBeTrue();
        expect(Gate::forUser($colleague)->allows('decide', $approval))->toBeFalse();
    });
});
