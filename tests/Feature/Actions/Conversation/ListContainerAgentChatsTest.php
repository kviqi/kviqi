<?php

use App\Actions\Conversation\Data\ContainerAgentChatData;
use App\Actions\Conversation\ListContainerAgentChats;
use App\Actions\Conversation\MarkConversationRead;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * `containerChatFixture()` with a second agent of the member's, Ada, and a container the member
 * is also in (`otherContainer`).
 *
 * @return array<string, mixed>
 */
function agentChatsFixture(): array
{
    $fixture = containerChatFixture();
    $fixture['ada'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['name' => 'Ada']);
    $fixture['otherContainer'] = secondaryTaskContainerFixture($fixture['stack'])['container'];
    $fixture['otherContainer']->users()->attach($fixture['member']);

    return $fixture;
}

function agentChatIn(User $person, AiAgent $agent, ?Container $container): Conversation
{
    return Conversation::factory()->chat($person, $agent->user)->create(['container_id' => $container?->id]);
}

/**
 * @param  array<string, mixed>  $fixture
 * @return Collection<string, ContainerAgentChatData> keyed by agent name
 */
function containerAgentChats(array $fixture): Collection
{
    return app(ListContainerAgentChats::class)->handle($fixture['member'], $fixture['container'])->keyBy(fn (ContainerAgentChatData $chat): string => $chat->agent->name);
}

describe('ListContainerAgentChats action', function (): void {
    it('lists every agent the person can use by name, each with their latest chat with it in the container', function (): void {
        $fixture = agentChatsFixture();
        agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        $latest = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        agentChatIn($fixture['member'], $fixture['agent'], null);
        agentChatIn($fixture['member'], $fixture['agent'], $fixture['otherContainer']);
        agentChatIn($fixture['member'], $fixture['ada'], $fixture['otherContainer']);
        AiAgent::factory()->ownedBy($fixture['user'])->create(['name' => 'Bo']);

        $agents = app(ListContainerAgentChats::class)->handle($fixture['member'], $fixture['container']);

        expect($agents->map(fn (ContainerAgentChatData $chat): string => $chat->agent->name)->all())->toBe(['Ada', 'Frank']);
        expect($agents[0]->agent->public_id)->toBe($fixture['ada']->public_id);
        expect($agents[0]->conversation_public_id)->toBeNull();
        expect($agents[1]->conversation_public_id)->toBe($latest->public_id);
    });

    it('takes the chat with the latest activity as the active one, and gives when it changed', function (): void {
        $fixture = agentChatsFixture();
        $first = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        $first->touch();

        $chats = containerAgentChats($fixture);
        expect($chats['Frank']->conversation_public_id)->toBe($first->public_id);
        expect($chats['Frank']->last_activity_at)->toBe($first->fresh()->updated_at->toIso8601String());
        expect($chats['Ada']->last_activity_at)->toBeNull();
    });

    it('never gives the person another\'s chat in the container', function (): void {
        $fixture = agentChatsFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($colleague);
        $theirs = Conversation::factory()->chat($colleague, $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        ConversationMessage::factory()->from($fixture['agent']->user, $theirs)->create();

        expect(containerAgentChats($fixture)['Frank']->conversation_public_id)->toBeNull();
        expect(containerAgentChats($fixture)['Frank']->unread_count)->toBe(0);
    });

    it('counts the unread messages in all the person\'s chats with each agent in the container', function (): void {
        $fixture = agentChatsFixture();
        $first = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $second = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $read = agentChatIn($fixture['member'], $fixture['ada'], $fixture['container']);
        $elsewhere = agentChatIn($fixture['member'], $fixture['agent'], $fixture['otherContainer']);
        ConversationMessage::factory()->from($fixture['agent']->user, $first)->count(2)->create();
        ConversationMessage::factory()->from($fixture['agent']->user, $second)->create();
        ConversationMessage::factory()->from($fixture['member'], $second)->create();
        ConversationMessage::factory()->from($fixture['ada']->user, $read)->create();
        ConversationMessage::factory()->from($fixture['agent']->user, $elsewhere)->count(5)->create();
        $this->travel(1)->minute();
        app(MarkConversationRead::class)->handle($fixture['member'], $read);
        $this->travel(1)->minute();
        ConversationMessage::factory()->from($fixture['ada']->user, $read)->create();

        $agents = containerAgentChats($fixture);

        expect($agents['Frank']->unread_count)->toBe(3);
        expect($agents['Ada']->unread_count)->toBe(1);
        expect(app(ListContainerAgentChats::class)->unreadCount($fixture['member'], $fixture['container']))->toBe(4);
        expect(app(ListContainerAgentChats::class)->unreadCount($fixture['member'], $fixture['otherContainer']))->toBe(5);
    });

    it('counts nothing unread for a container the person has no chats in', function (): void {
        $fixture = agentChatsFixture();

        expect(app(ListContainerAgentChats::class)->unreadCount($fixture['member'], $fixture['container']))->toBe(0);
        expect(containerAgentChats($fixture)->every(fn (ContainerAgentChatData $chat): bool => $chat->unread_count === 0 && ! $chat->is_working))->toBeTrue();
    });

    it('shows an agent as working while one of its runs answers in a chat in the container', function (): void {
        $fixture = agentChatsFixture();
        $chat = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        $elsewhere = agentChatIn($fixture['member'], $fixture['ada'], $fixture['otherContainer']);
        $runIn = fn (AiAgent $agent, Conversation $conversation, AgentRunStatus $status): AiRun => AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $agent->id,
            'requested_by' => $fixture['member']->id,
            'conversation_id' => $conversation->id,
            'status' => $status,
        ]);
        $running = $runIn($fixture['agent'], $chat, AgentRunStatus::Running);
        $runIn($fixture['ada'], $elsewhere, AgentRunStatus::Running);

        expect(containerAgentChats($fixture)['Frank']->is_working)->toBeTrue();
        expect(containerAgentChats($fixture)['Ada']->is_working)->toBeFalse();

        $running->update(['status' => AgentRunStatus::Succeeded]);

        expect(containerAgentChats($fixture)['Frank']->is_working)->toBeFalse();
    });

    it('reads the same number of queries whatever the number of agents and chats', function (): void {
        $fixture = agentChatsFixture();
        $countQueries = function () use ($fixture): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(ListContainerAgentChats::class)->handle($fixture['member'], $fixture['container']);
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };
        $chat = agentChatIn($fixture['member'], $fixture['agent'], $fixture['container']);
        ConversationMessage::factory()->from($fixture['agent']->user, $chat)->create();
        $withOne = $countQueries();

        foreach (range(1, 4) as $ignored) {
            $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
            $more = agentChatIn($fixture['member'], $agent, $fixture['container']);
            ConversationMessage::factory()->from($agent->user, $more)->create();
        }

        expect($countQueries())->toBe($withOne);
    });
});
