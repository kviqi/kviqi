<?php

use App\Actions\Conversation\LeaveChat;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentRunStatus;
use App\Events\UserWorkspaceChanged;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/**
 * A live run of the fixture's agent, requested by this person, answering in this conversation.
 *
 * @param  array<string, mixed>  $fixture
 */
function liveChatRun(array $fixture, Conversation $chat, User $requester): AiRun
{
    return AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $requester->id,
        'conversation_id' => $chat->id,
        'status' => AgentRunStatus::Running,
    ]);
}

describe('LeaveChat action', function (): void {
    it('takes the person and their agents out and stops only their own runs while someone stays', function (): void {
        $fixture = agentTaskFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $chat = Conversation::factory()->chat($fixture['user'], $colleague, $fixture['agent']->user)->create();
        $leaversRun = liveChatRun($fixture, $chat, $fixture['user']);
        $colleaguesRun = liveChatRun($fixture, $chat, $colleague);

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        expect($chat->participants()->pluck('user_id')->all())->toEqualCanonicalizing([$colleague->id]);
        expect($leaversRun->fresh()->status)->toBe(AgentRunStatus::Cancelled);
        expect($colleaguesRun->fresh()->status)->toBe(AgentRunStatus::Running);
    });

    it('deletes the chat and its messages when the last person leaves, stops their run and tells no one', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agent']->user)->create();
        ConversationMessage::factory()->from($fixture['user'], $chat)->create();
        $run = liveChatRun($fixture, $chat, $fixture['user']);
        Event::fake([UserWorkspaceChanged::class]);

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        expect(Conversation::query()->whereKey($chat->id)->exists())->toBeFalse();
        expect(ConversationMessage::query()->where('conversation_id', $chat->id)->exists())->toBeFalse();
        expect($run->fresh()->status)->toBe(AgentRunStatus::Cancelled);
        expect($run->fresh()->conversation_id)->toBeNull();
        Event::assertNotDispatched(UserWorkspaceChanged::class);
    });

    it('deletes a channel with its messages and connected tools when the last person leaves, keeping the tool\'s user', function (): void {
        $fixture = agentTaskFixture();
        $channel = Conversation::factory()->channel($fixture['user'], $fixture['agent']->user)->create();
        $tool = ConversationIntegration::factory()->create(['conversation_id' => $channel->id]);
        $toolMessage = ConversationMessage::factory()->from($tool->user, $channel)->create();

        app(LeaveChat::class)->handle($fixture['user'], $channel);

        expect(Conversation::query()->whereKey($channel->id)->exists())->toBeFalse();
        expect(ConversationIntegration::query()->whereKey($tool->id)->exists())->toBeFalse();
        expect(User::query()->whereKey($tool->user_id)->exists())->toBeTrue();
        expect(ConversationMessage::query()->whereKey($toolMessage->id)->exists())->toBeFalse();
    });

    it('expires the chat\'s pending approvals when it is deleted, and leaves decided ones', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agent']->user)->create();
        $run = liveChatRun($fixture, $chat, $fixture['user']);
        $pending = AiApproval::factory()->forRun($run)->createSubtasks($fixture['task'])->create();
        $denied = AiApproval::factory()->forRun($run)->createSubtasks($fixture['task'])->decided(AgentApprovalStatus::Denied)->create();

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        expect($pending->fresh()->status)->toBe(AgentApprovalStatus::Expired);
        expect($pending->fresh()->result_message)->toBe('The chat was deleted before this was decided.');
        expect($denied->fresh()->status)->toBe(AgentApprovalStatus::Denied);
    });

    it('keeps the chat\'s pending approvals while someone stays', function (): void {
        $fixture = agentTaskFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $chat = Conversation::factory()->chat($fixture['user'], $colleague, $fixture['agent']->user)->create();
        $approval = AiApproval::factory()->forRun(liveChatRun($fixture, $chat, $colleague))->createSubtasks($fixture['task'])->create();

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        expect($approval->fresh()->status)->toBe(AgentApprovalStatus::Pending);
    });

    it('refuses to leave a direct conversation', function (): void {
        $fixture = agentConversationFixture();

        expectValidationError(fn () => app(LeaveChat::class)->handle($fixture['user'], $fixture['conversation']), 'conversation');

        expect($fixture['conversation']->hasParticipant($fixture['user']))->toBeTrue();
    });
});
