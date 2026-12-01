<?php

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Enums\AgentFollowUpStatus;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Models\AiAgent;
use App\Models\AiFollowUp;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Mockery\MockInterface;

describe('starting due follow-ups when a runtime syncs', function (): void {
    it('queues a run for a due follow-up in the conversation and claims it in the same sync', function (): void {
        $fixture = agentTaskFixture();
        $agentUser = $fixture['agent']->user;
        $conversation = Conversation::factory()->between($fixture['user'], $agentUser)->create();
        ConversationMessage::factory()->from($agentUser, $conversation)->create(['body' => 'I will check the benchmark tomorrow.']);
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create([
            'note' => 'Check the benchmark.',
            'task_id' => $fixture['task']->id,
        ]);

        $result = syncAgentRuntime($fixture);

        $run = agentRuns($fixture)->sole();
        expect($result->claims)->toHaveCount(1);
        expect($result->claims[0]->run)->toBe($run->public_id);
        expect($result->claims[0]->prompt)->toBe('Follow up: Check the benchmark.');
        expect($run->status)->toBe(AgentRunStatus::Running);
        expect($run->requested_by)->toBe($fixture['user']->id);
        expect($run->conversation_id)->toBe($conversation->id);
        expect($run->task_id)->toBe($fixture['task']->id);
        expect($run->context_snapshot['thread'])->toBe([['author' => $agentUser->name, 'body' => 'I will check the benchmark tomorrow.']]);
        expect($run->context_snapshot['task']['public_id'])->toBe($fixture['task']->public_id);
        expect($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Started);
        expect($followUp->fresh()->run_id)->toBe($run->id);
    });

    it('starts the conversation when there is none yet', function (): void {
        $fixture = agentTaskFixture();
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        syncAgentRuntime($fixture);

        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();
        expect(agentRuns($fixture)->sole()->conversation_id)->toBe($conversation->id);
    });

    it('keeps the latest message in the run\'s thread even when it alone is longer than the window', function (): void {
        $fixture = agentTaskFixture();
        $agentUser = $fixture['agent']->user;
        $conversation = Conversation::factory()->between($fixture['user'], $agentUser)->create();
        ConversationMessage::factory()->from($fixture['user'], $conversation)->create(['body' => 'Write up the benchmark.']);
        $longAnswer = str_repeat('a', QueueAgentRun::CONVERSATION_THREAD_MAX_CHARACTERS + 1);
        ConversationMessage::factory()->from($agentUser, $conversation)->create(['body' => $longAnswer]);
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        syncAgentRuntime($fixture);

        expect(agentRuns($fixture)->sole()->context_snapshot['thread'])->toBe([['author' => $agentUser->name, 'body' => $longAnswer]]);
    });

    it('waits until the follow-up is due', function (): void {
        $fixture = agentTaskFixture();
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->create(['due_at' => now()->addHour()]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);

        expect($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Scheduled);
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });

    it('starts a follow-up only once over two syncs', function (): void {
        $fixture = agentTaskFixture();
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        syncAgentRuntime($fixture);
        syncAgentRuntime($fixture, capacity: 3);

        expect(agentRuns($fixture)->count())->toBe(1);
    });

    it('starts at most one follow-up per agent in a sync, oldest first', function (): void {
        $fixture = agentTaskFixture();
        $older = AiFollowUp::factory()->forAgent($fixture['agent'])->create(['due_at' => now()->subHours(2)]);
        $newer = AiFollowUp::factory()->forAgent($fixture['agent'])->create(['due_at' => now()->subHour()]);

        expect(syncAgentRuntime($fixture, capacity: 3)->claims)->toHaveCount(1);

        expect($older->fresh()->status)->toBe(AgentFollowUpStatus::Started);
        expect($newer->fresh()->status)->toBe(AgentFollowUpStatus::Scheduled);
    });

    it('starts no more follow-ups than the runtime has room for', function (): void {
        $fixture = agentTaskFixture();
        $runtime = AiRuntime::query()->findOrFail($fixture['agent']->runtime_id);
        $otherAgent = AiAgent::factory()->ownedBy($fixture['user'], $runtime)->create();
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();
        AiFollowUp::factory()->forAgent($otherAgent)->due()->create();

        expect(syncAgentRuntime($fixture)->claims)->toHaveCount(1);

        expect(AiFollowUp::query()->where('status', AgentFollowUpStatus::Started)->whereIn('agent_id', [$fixture['agent']->id, $otherAgent->id])->count())->toBe(1);
    });

    it('leaves the room to runs already waiting for the runtime', function (): void {
        $fixture = agentTaskFixture();
        $waiting = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'runtime_id' => $fixture['agent']->runtime_id,
        ]);
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        $claims = syncAgentRuntime($fixture)->claims;

        expect($claims)->toHaveCount(1);
        expect($claims[0]->run)->toBe($waiting->public_id);
        expect($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Scheduled);
    });

    it('cancels the follow-up when the agent can no longer be used', function (): void {
        $fixture = agentTaskFixture();
        $fixture['agent']->update(['active' => false]);
        $followUp = AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create();

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);

        expect($followUp->fresh()->status)->toBe(AgentFollowUpStatus::Cancelled);
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });

    it('uses the conversation stored on the follow-up', function (): void {
        $fixture = agentTaskFixture();
        $stored = Conversation::factory()->create(['stack_id' => $fixture['stack']->id]);
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create(['conversation_id' => $stored->id]);

        syncAgentRuntime($fixture);

        expect(agentRuns($fixture)->sole()->conversation_id)->toBe($stored->id);
        expect(Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->exists())->toBeFalse();
    });

    it('drops the task when the person can no longer see it', function (): void {
        $fixture = agentTaskFixture(fn (array $fixture): User => User::factory()->create(['stack_id' => $fixture['stack']->id]));
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        AiFollowUp::factory()->forAgent($fixture['agent'])->due()->create(['task_id' => $fixture['task']->id]);

        syncAgentRuntime($fixture);

        $run = agentRuns($fixture)->sole();
        expect($run->task_id)->toBeNull();
        expect($run->context_snapshot)->not->toHaveKey('task');
    });

    it('cancels a follow-up that fails to start and still starts the next one in the same sync', function (): void {
        Exceptions::fake();
        $fixture = agentTaskFixture();
        $runtime = AiRuntime::query()->findOrFail($fixture['agent']->runtime_id);
        $otherAgent = AiAgent::factory()->ownedBy($fixture['user'], $runtime)->create();
        $failing = AiFollowUp::factory()->forAgent($fixture['agent'])->create(['due_at' => now()->subHours(2)]);
        $next = AiFollowUp::factory()->forAgent($otherAgent)->create([
            'due_at' => now()->subHour(),
            'conversation_id' => Conversation::factory()->between($fixture['user'], $otherAgent->user)->create()->id,
        ]);
        $this->mock(FindOrCreateDirectConversation::class, fn (MockInterface $mock) => $mock
            ->shouldReceive('handle')
            ->andThrow(new RuntimeException('Conversation could not be created.')));

        $claims = syncAgentRuntime($fixture)->claims;

        expect($failing->fresh()->status)->toBe(AgentFollowUpStatus::Cancelled);
        expect(agentRuns($fixture)->exists())->toBeFalse();
        expect($next->fresh()->status)->toBe(AgentFollowUpStatus::Started);
        expect($claims)->toHaveCount(1);
        expect($claims[0]->run)->toBe(AiRun::query()->whereKey($next->fresh()->run_id)->value('public_id'));
        Exceptions::assertReported(RuntimeException::class);
    });
});
