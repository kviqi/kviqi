<?php

use App\Actions\Conversation\ListChatAgents;
use App\Actions\Conversation\ListConversationAgentRuns;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;

/**
 * A member who can see one container, their own agents Zed and Ada, a shared agent, and a
 * colleague's agent they cannot use.
 *
 * @return array<string, mixed>
 */
function chatAgentsFixture(): array
{
    $fixture = hiddenMainContainerFixture();
    $fixture['zed'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['name' => 'Zed']);
    $fixture['ada'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['name' => 'Ada']);
    $sharedMachine = AiRuntime::factory()->ownedBy($fixture['admin'])->shared()->create();
    $fixture['shared'] = AiAgent::factory()->ownedBy($fixture['admin'], $sharedMachine)->create(['name' => 'Mia', 'owner_user_id' => null]);
    $fixture['colleagues'] = AiAgent::factory()->ownedBy($fixture['admin'])->create(['name' => 'Bo']);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function chatAgentRun(array $fixture, AiAgent $agent, array $attributes = []): AiRun
{
    return AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $agent->id,
        'requested_by' => $fixture['member']->id,
        ...$attributes,
    ]);
}

describe('ListChatAgents action', function (): void {
    it('lists the agents the person can chat with by name, with their direct conversation once it exists', function (): void {
        $fixture = chatAgentsFixture();
        $withZed = Conversation::factory()->between($fixture['member'], $fixture['zed']->user)->create();
        Conversation::factory()->between($fixture['admin'], $fixture['ada']->user)->create();

        $agents = app(ListChatAgents::class)->handle($fixture['member']);

        expect($agents->map(fn ($listed) => $listed->agent->name)->all())->toBe(['Ada', 'Mia', 'Zed'])
            ->and($agents[0]->conversation_public_id)->toBeNull()
            ->and($agents[1]->conversation_public_id)->toBeNull()
            ->and($agents[2]->conversation_public_id)->toBe($withZed->public_id)
            ->and($agents[1]->agent->is_shared)->toBeTrue();
    });

    it('gives each agent its newest active run, without a task the person cannot see', function (): void {
        $fixture = chatAgentsFixture();
        $visibleTask = Task::factory()->for($fixture['visible'])->for($fixture['open'], 'status')->create(['title' => 'Fix login redirect']);
        $hiddenTask = Task::factory()->for($fixture['hidden'])->for($fixture['open'], 'status')->create(['title' => 'Secret plan']);
        chatAgentRun($fixture, $fixture['zed'], ['task_id' => $visibleTask->id, 'status' => AgentRunStatus::Queued]);
        $zedNewest = chatAgentRun($fixture, $fixture['zed'], ['task_id' => $visibleTask->id, 'status' => AgentRunStatus::Running]);
        chatAgentRun($fixture, $fixture['zed'], ['task_id' => $visibleTask->id, 'status' => AgentRunStatus::Succeeded]);
        $adaRun = chatAgentRun($fixture, $fixture['ada'], ['task_id' => $hiddenTask->id, 'conversation_id' => Conversation::factory()->between($fixture['member'], $fixture['ada']->user)->create()->id]);

        $agents = app(ListChatAgents::class)->handle($fixture['member'])->keyBy(fn ($listed) => $listed->agent->name);

        expect($agents['Zed']->active_run->public_id)->toBe($zedNewest->public_id)
            ->and($agents['Zed']->active_run->task_title)->toBe('Fix login redirect')
            ->and($agents['Zed']->agent->is_working)->toBeTrue()
            ->and($agents['Ada']->active_run->public_id)->toBe($adaRun->public_id)
            ->and($agents['Ada']->active_run->task_title)->toBeNull()
            ->and($agents['Mia']->active_run)->toBeNull();
    });

    it('does not show someone else\'s conversation run with a shared agent', function (): void {
        $fixture = chatAgentsFixture();
        chatAgentRun($fixture, $fixture['shared'], [
            'requested_by' => $fixture['admin']->id,
            'conversation_id' => Conversation::factory()->between($fixture['admin'], $fixture['shared']->user)->create()->id,
        ]);

        $shared = app(ListChatAgents::class)->handle($fixture['member'])->first(fn ($listed) => $listed->agent->name === 'Mia');

        expect($shared->active_run)->toBeNull()
            ->and($shared->agent->is_working)->toBeTrue();
    });

    it('lists nothing for a person without agents', function (): void {
        $loner = User::factory()->create();

        expect(app(ListChatAgents::class)->handle($loner))->toBeEmpty();
    });
});

describe('ListConversationAgentRuns action', function (): void {
    it('returns the latest runs of the agent in the person\'s direct conversation with it', function (): void {
        $fixture = chatAgentsFixture();
        $conversation = Conversation::factory()->between($fixture['member'], $fixture['zed']->user)->create();
        $runs = collect(range(1, ListConversationAgentRuns::LIMIT + 1))
            ->map(fn () => chatAgentRun($fixture, $fixture['zed'], ['conversation_id' => $conversation->id, 'status' => AgentRunStatus::Succeeded]));
        chatAgentRun($fixture, $fixture['ada'], ['conversation_id' => $conversation->id]);

        $listed = app(ListConversationAgentRuns::class)->handle($fixture['member'], $conversation);

        expect($listed->pluck('public_id')->all())->toBe($runs->reverse()->take(ListConversationAgentRuns::LIMIT)->pluck('public_id')->values()->all());
    });

    it('returns no runs of a colleague\'s agent the person may not open', function (): void {
        $fixture = chatAgentsFixture();
        $conversation = Conversation::factory()->between($fixture['member'], $fixture['colleagues']->user)->create();
        chatAgentRun($fixture, $fixture['colleagues'], ['requested_by' => $fixture['member']->id, 'conversation_id' => $conversation->id]);

        expect(app(ListConversationAgentRuns::class)->handle($fixture['member'], $conversation))->toBeEmpty();
    });

    it('returns no runs for a conversation with a person or a group chat', function (): void {
        $fixture = chatAgentsFixture();
        $withPerson = Conversation::factory()->between($fixture['member'], $fixture['admin'])->create();
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['zed']->user)->create();
        chatAgentRun($fixture, $fixture['zed'], ['conversation_id' => $chat->id]);

        expect(app(ListConversationAgentRuns::class)->handle($fixture['member'], $withPerson))->toBeEmpty()
            ->and(app(ListConversationAgentRuns::class)->handle($fixture['member'], $chat))->toBeEmpty();
    });
});
