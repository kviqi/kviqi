<?php

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\Conversation\Data\ListChatsData;
use App\Actions\Conversation\ListChats;
use App\Enums\ContainerType;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * A chat the person started with the given agent, in a container when one is given.
 */
function listedChat(User $person, AiAgent $agent, ?Container $container = null): Conversation
{
    return Conversation::factory()->chat($person, $agent->user)->create(['container_id' => $container?->id]);
}

/**
 * @return list<string>
 */
function listedChatIds(User $person, ?Container $container = null, ?AiAgent $agent = null): array
{
    return app(ListChats::class)->handle($person, $container, $agent)->pluck('public_id')->all();
}

describe('ListChats action', function (): void {
    it('lists the person\'s chats in a container, latest activity first', function (): void {
        $fixture = containerChatFixture();
        $other = secondaryTaskContainerFixture($fixture['stack'])['container'];
        $other->users()->attach($fixture['member']);
        $older = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        listedChat($fixture['member'], $fixture['agent'], $other);
        listedChat($fixture['member'], $fixture['agent']);
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($colleague);
        listedChat($colleague, AiAgent::factory()->ownedBy($colleague)->create(), $fixture['container']);
        $this->travel(1)->minute();
        $newer = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);

        expect(listedChatIds($fixture['member'], $fixture['container']))->toBe([$newer->public_id, $older->public_id]);
    });

    it('lists the person\'s chats with an agent, those in containers and those without', function (): void {
        $fixture = containerChatFixture();
        $zed = AiAgent::factory()->ownedBy($fixture['member'])->create(['name' => 'Zed']);
        $inContainer = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        $plain = listedChat($fixture['member'], $fixture['agent']);
        listedChat($fixture['member'], $zed, $fixture['container']);
        Conversation::factory()->between($fixture['member'], $fixture['agent']->user)->create();

        expect(listedChatIds($fixture['member'], agent: $fixture['agent']))->toBe([$plain->public_id, $inContainer->public_id]);
        expect(listedChatIds($fixture['member'], $fixture['container'], $fixture['agent']))->toBe([$inContainer->public_id]);
    });

    it('lists only chats the person takes part in', function (): void {
        $fixture = containerChatFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($colleague);
        listedChat($colleague, AiAgent::factory()->ownedBy($colleague)->create(), $fixture['container']);
        Conversation::factory()->channel($fixture['member'])->create(['container_id' => $fixture['container']->id]);

        expect(listedChatIds($fixture['member'], $fixture['container']))->toBe([]);
        expect(listedChatIds($colleague, $fixture['container']))->toHaveCount(1);
    });

    it('summarises each chat with its container, how many tasks it is about and its unread messages', function (): void {
        $fixture = containerChatFixture(ContainerType::Sprint);
        $chat = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $chat->attachedTasks()->attach([$fixture['task']->id, containerChatTask($fixture)->id]);
        ConversationMessage::factory()->from($fixture['agent']->user, $chat)->count(2)->create();

        $listed = app(ListChats::class)->handle($fixture['member'], $fixture['container'])->sole();

        expect($listed->container?->public_id)->toBe($fixture['container']->public_id);
        expect($listed->container?->name)->toBe('Website');
        expect($listed->container?->type)->toBe(ContainerType::Sprint);
        expect($listed->container?->is_hidden)->toBeFalse();
        expect($listed->attached_task_count)->toBe(2);
        expect($listed->unread_count)->toBe(2);
        expect($listed->last_message)->not->toBeNull();
    });

    it('hides the name of a container the person can no longer see', function (): void {
        $fixture = containerChatFixture();
        listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $fixture['container']->users()->detach($fixture['member']);

        $listed = app(ListChats::class)->handle($fixture['member'], agent: $fixture['agent'])->sole();

        expect($listed->container?->public_id)->toBe($fixture['container']->public_id);
        expect($listed->container?->is_hidden)->toBeTrue();
        expect($listed->container?->name)->toBe(ContainerSummaryData::HIDDEN_NAME);
    });

    it('reads the same number of queries whatever the number of chats', function (): void {
        $fixture = containerChatFixture();
        $countQueries = function () use ($fixture): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(ListChats::class)->handle($fixture['member'], $fixture['container']);
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };
        $chat = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $chat->attachedTasks()->attach($fixture['task']->id);
        ConversationMessage::factory()->from($fixture['agent']->user, $chat)->create();
        $withOne = $countQueries();

        foreach (range(1, 4) as $ignored) {
            $more = listedChat($fixture['member'], AiAgent::factory()->ownedBy($fixture['member'])->create(), $fixture['container']);
            $more->attachedTasks()->attach($fixture['task']->id);
            ConversationMessage::factory()->from($fixture['member'], $more)->create();
        }

        expect($countQueries())->toBe($withOne);
    });
});

describe('ListChats by public ids', function (): void {
    it('lists the chats in a container and with an agent named by public id', function (): void {
        $fixture = containerChatFixture();
        $chat = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        listedChat($fixture['member'], AiAgent::factory()->ownedBy($fixture['member'])->create(), $fixture['container']);

        $listed = app(ListChats::class)->handleData($fixture['member'], ListChatsData::validateAndCreate([
            'container_public_id' => $fixture['container']->public_id,
            'agent_public_id' => $fixture['agent']->public_id,
        ]));

        expect($listed->pluck('public_id')->all())->toBe([$chat->public_id]);
    });

    it('lists all the person\'s chats when given neither', function (): void {
        $fixture = containerChatFixture();
        $inContainer = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $plain = listedChat($fixture['member'], $fixture['agent']);

        $listed = app(ListChats::class)->handleData($fixture['member'], ListChatsData::validateAndCreate([]));

        expect($listed->pluck('public_id')->all())->toEqualCanonicalizing([$inContainer->public_id, $plain->public_id]);
    });

    it('does not find a container the person cannot see', function (): void {
        $fixture = containerChatFixture();
        $hidden = $fixture['hiddenTask']->container()->value('public_id');

        expect(fn () => app(ListChats::class)->handleData($fixture['member'], ListChatsData::validateAndCreate(['container_public_id' => $hidden])))
            ->toThrow(ModelNotFoundException::class);
    });

    it('refuses an agent the person cannot use', function (): void {
        $fixture = containerChatFixture();
        $colleaguesAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        expectValidationError(fn () => app(ListChats::class)->handleData($fixture['member'], ListChatsData::validateAndCreate([
            'agent_public_id' => $colleaguesAgent->public_id,
        ])), 'agent_public_id');
    });
});

describe('ListChats for an agent\'s details', function (): void {
    it('lists the person\'s chats with the agent of their direct conversation, container chats included', function (): void {
        $fixture = containerChatFixture();
        $direct = Conversation::factory()->between($fixture['member'], $fixture['agent']->user)->create();
        $inContainer = listedChat($fixture['member'], $fixture['agent'], $fixture['container']);
        $this->travel(1)->minute();
        $plain = listedChat($fixture['member'], $fixture['agent']);
        listedChat($fixture['member'], AiAgent::factory()->ownedBy($fixture['member'])->create());

        $listed = app(ListChats::class)->withAgentOf($fixture['member'], $direct);

        expect($listed->pluck('public_id')->all())->toBe([$plain->public_id, $inContainer->public_id]);
    });

    it('lists none for a chat, a conversation with a person, or an agent the person may not open', function (Closure $conversation): void {
        $fixture = containerChatFixture();
        listedChat($fixture['member'], $fixture['agent'], $fixture['container']);

        expect(app(ListChats::class)->withAgentOf($fixture['member'], $conversation($fixture)))->toBeEmpty();
    })->with([
        'a chat' => [fn (array $fixture): Conversation => listedChat($fixture['member'], $fixture['agent'])],
        'a person' => [fn (array $fixture): Conversation => Conversation::factory()->between($fixture['member'], $fixture['user'])->create()],
        'a colleague\'s agent' => [function (array $fixture): Conversation {
            $colleaguesAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();
            listedChat($fixture['member'], $colleaguesAgent);

            return Conversation::factory()->between($fixture['member'], $colleaguesAgent->user)->create();
        }],
    ]);
});
