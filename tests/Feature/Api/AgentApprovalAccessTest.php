<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Data\ProposeSubtasksData;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\ListConversations;
use App\Actions\Conversation\MarkConversationRead;
use App\Enums\AgentApprovalStatus;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * A pending proposal of one subtask from Frank, for the stack admin who started his run.
 *
 * @return array<string, mixed>
 */
function approvalAccessFixture(): array
{
    $fixture = agentTaskFixture();
    $fixture['run'] = AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['user']->id,
        'task_id' => $fixture['task']->id,
        'runtime_id' => $fixture['agent']->runtime_id,
    ]);
    $fixture['approval'] = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'], ['Compare engines'])->create();

    return $fixture;
}

dataset('approval outsiders', [
    'a colleague who can see the task' => [fn (array $fixture): User => User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id])],
    'a platform admin' => [fn (array $fixture): User => User::factory()->create(['stack_id' => $fixture['stack']->id, 'is_admin' => true])],
]);

describe('deciding approvals over the API', function (): void {
    it('lets the requester approve', function (): void {
        $fixture = approvalAccessFixture();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson(route('api.approvals.approve', $fixture['approval']))
            ->assertSuccessful()
            ->assertJsonPath('status', 'approved');

        expect(Task::query()->where('parent_task_id', $fixture['task']->id)->pluck('title')->all())->toBe(['Compare engines']);
    });

    it('lets the requester deny', function (): void {
        $fixture = approvalAccessFixture();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson(route('api.approvals.deny', $fixture['approval']))
            ->assertSuccessful()
            ->assertJsonPath('status', 'denied');
    });

    it('answers 422 for an approval that was already decided', function (): void {
        $fixture = approvalAccessFixture();
        $fixture['approval']->update(['status' => AgentApprovalStatus::Denied]);
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson(route('api.approvals.approve', $fixture['approval']))->assertUnprocessable();
    });

    it('hides an approval from everyone else', function (Closure $outsider): void {
        $fixture = approvalAccessFixture();
        Sanctum::actingAs($outsider($fixture), ['*']);

        $this->postJson(route('api.approvals.approve', $fixture['approval']))->assertNotFound();
        $this->postJson(route('api.approvals.deny', $fixture['approval']))->assertNotFound();

        expect($fixture['approval']->fresh()->status)->toBe(AgentApprovalStatus::Pending);
    })->with('approval outsiders');
});

describe('deciding approvals on the web', function (): void {
    it('lets the requester approve and deny', function (): void {
        $fixture = approvalAccessFixture();
        $other = AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->create();

        $this->actingAs($fixture['user'])->post(route('inbox.approvals.approve', $fixture['approval']))->assertRedirect();
        $this->actingAs($fixture['user'])->post(route('inbox.approvals.deny', $other))->assertRedirect();

        expect($fixture['approval']->fresh()->status)->toBe(AgentApprovalStatus::Approved);
        expect($other->fresh()->status)->toBe(AgentApprovalStatus::Denied);
    });

    it('hides an approval from everyone else', function (Closure $outsider): void {
        $fixture = approvalAccessFixture();
        $this->actingAs($outsider($fixture));

        $this->post(route('inbox.approvals.approve', $fixture['approval']))->assertNotFound();
        $this->post(route('inbox.approvals.deny', $fixture['approval']))->assertNotFound();

        expect($fixture['approval']->fresh()->status)->toBe(AgentApprovalStatus::Pending);
    })->with('approval outsiders');
});

/**
 * A proposal made the way the tool makes it, so its approval message is in the conversation.
 *
 * @param  array<string, mixed>  $fixture
 */
function proposeForUnread(array $fixture): AiApproval
{
    $approval = app(ProposeAgentAction::class)->subtasks(
        $fixture['run'],
        $fixture['user'],
        $fixture['agent']->user,
        $fixture['task'],
        ProposeSubtasksData::validateAndCreate(['subtasks' => [['title' => 'Compare engines']]]),
    );

    return AiApproval::query()->where('public_id', $approval->approval_id)->sole();
}

describe('pending approvals in the unread count', function (): void {
    it('counts a pending approval after the conversation is read, until it is decided', function (): void {
        $fixture = agentTaskFixture();
        $fixture['run'] = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $fixture['agent']->id, 'requested_by' => $fixture['user']->id, 'task_id' => $fixture['task']->id]);
        $approval = proposeForUnread($fixture);
        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();
        $unread = fn (): int => app(CountUnreadMessages::class)->handle($fixture['user']);

        expect($unread())->toBe(1);
        app(MarkConversationRead::class)->handle($fixture['user'], $conversation);
        expect($unread())->toBe(1);

        app(ApproveAgentAction::class)->handle($fixture['user'], $approval);
        app(MarkConversationRead::class)->handle($fixture['user'], $conversation);
        expect($unread())->toBe(0);
    });

    it('stops counting a pending approval once it is denied', function (): void {
        $fixture = agentTaskFixture();
        $fixture['run'] = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $fixture['agent']->id, 'requested_by' => $fixture['user']->id, 'task_id' => $fixture['task']->id]);
        $approval = proposeForUnread($fixture);
        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();

        app(DenyAgentAction::class)->handle($fixture['user'], $approval);
        app(MarkConversationRead::class)->handle($fixture['user'], $conversation);

        expect(app(CountUnreadMessages::class)->handle($fixture['user']))->toBe(0);
    });

    it('adds a waiting approval and a new message together', function (): void {
        $fixture = agentTaskFixture();
        $fixture['run'] = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $fixture['agent']->id, 'requested_by' => $fixture['user']->id, 'task_id' => $fixture['task']->id]);
        proposeForUnread($fixture);
        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();
        app(MarkConversationRead::class)->handle($fixture['user'], $conversation);

        ConversationMessage::factory()->from($fixture['agent']->user, $conversation)->create();

        expect(app(CountUnreadMessages::class)->handle($fixture['user']))->toBe(2);
        expect(app(ListConversations::class)->handle($fixture['user'])->sole()->unread_count)->toBe(2);
    });

    it('stops counting a pending approval once it expires', function (): void {
        $fixture = agentTaskFixture();
        $fixture['run'] = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $fixture['agent']->id, 'requested_by' => $fixture['user']->id, 'task_id' => $fixture['task']->id]);
        proposeForUnread($fixture);
        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();
        app(MarkConversationRead::class)->handle($fixture['user'], $conversation);

        $this->travel(AiApproval::EXPIRES_AFTER_DAYS + 1)->days();

        expect(app(CountUnreadMessages::class)->handle($fixture['user']))->toBe(0);
    });
});
