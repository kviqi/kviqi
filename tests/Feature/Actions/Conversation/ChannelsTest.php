<?php

use App\Actions\Conversation\CreateChannel;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\JoinChannel;
use App\Actions\Conversation\ListPublicChannels;
use App\Actions\Conversation\UpdateChannel;
use App\Enums\ConversationKind;
use App\Enums\ConversationVisibility;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * @param  array<string, mixed>  $input
 */
function createChannelAs(User $person, array $input = []): Conversation
{
    return app(CreateChannel::class)->handle($person, ChannelData::validateAndCreate([
        'name' => 'launch',
        'visibility' => 'public',
        ...$input,
    ]));
}

/**
 * @param  array<string, mixed>  $input
 */
function updateChannelAs(User $person, Conversation $channel, array $input = []): Conversation
{
    return app(UpdateChannel::class)->handle($person, $channel, ChannelData::validateAndCreate([
        'name' => (string) $channel->title,
        'visibility' => $channel->visibility->value,
        'description' => $channel->description,
        ...$input,
    ]));
}

/**
 * @return list<int>
 */
function channelParticipantIds(Conversation $conversation): array
{
    return $conversation->participants()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all();
}

function channelsInStack(Stack $stack): int
{
    return Conversation::query()->where('stack_id', $stack->id)->where('kind', ConversationKind::Channel->value)->count();
}

describe('CreateChannel action', function (): void {
    it('creates a channel with its creator in it, without the leading # and with a trimmed description', function (): void {
        ['member' => $person] = stackFixture();

        $channel = createChannelAs($person, ['name' => '  #launch ', 'visibility' => 'private', 'description' => '  Shipping the beta  ']);

        $stored = $channel->fresh();
        expect($stored->kind)->toBe(ConversationKind::Channel);
        expect($stored->title)->toBe('launch');
        expect($stored->visibility)->toBe(ConversationVisibility::Private);
        expect($stored->description)->toBe('Shipping the beta');
        expect($stored->created_by)->toBe($person->id);
        expect(channelParticipantIds($stored))->toBe([$person->id]);
    });

    it('stores a blank description as none', function (): void {
        ['member' => $person] = stackFixture();

        $channel = createChannelAs($person, ['description' => '   ']);

        expect($channel->fresh()->description)->toBeNull();
    });

    it('refuses a name another channel in the stack has, whatever its case or a leading #', function (string $name): void {
        ['stack' => $stack, 'member' => $person] = stackFixture();
        Conversation::factory()->channel($person)->create(['title' => 'launch']);

        expectValidationError(fn () => createChannelAs($person, ['name' => $name]), 'name');

        expect(channelsInStack($stack))->toBe(1);
    })->with([
        'another case' => ['Launch'],
        'with a #' => ['#LAUNCH'],
        'padded' => ['  #launch  '],
    ]);

    it('allows a name a channel in another stack or a chat in the same stack has', function (): void {
        ['stack' => $stack, 'member' => $person] = stackFixture();
        Conversation::factory()->channel(User::factory()->create())->create(['title' => 'launch']);
        Conversation::factory()->chat($person)->create(['title' => 'launch']);

        createChannelAs($person, ['name' => 'launch']);

        expect(channelsInStack($stack))->toBe(1);
    });

    it('refuses a name that is empty without its #', function (string $name): void {
        ['stack' => $stack, 'member' => $person] = stackFixture();

        expectValidationError(fn () => createChannelAs($person, ['name' => $name]), 'name');

        expect(channelsInStack($stack))->toBe(0);
    })->with([
        'only a #' => ['#'],
        'spaces around a #' => ['  #  '],
    ]);

    it('validates the visibility and the description length', function (array $input, string $key): void {
        expectValidationError(fn () => ChannelData::validateAndCreate(['name' => 'launch', 'visibility' => 'public', ...$input]), $key);
    })->with([
        'an unknown visibility' => [['visibility' => 'secret'], 'visibility'],
        'a description over 250 characters' => [['description' => str_repeat('a', 251)], 'description'],
    ]);
});

describe('UpdateChannel action', function (): void {
    it('renames the channel, changes its description and makes it private, keeping its place in the inbox', function (Closure $actor): void {
        $fixture = stackFixture();
        $channel = Conversation::factory()->channel($fixture['member'], $fixture['admin'])->create(['title' => 'launch']);
        $updatedAt = $channel->fresh()->updated_at;
        $this->travel(5)->minutes();

        updateChannelAs($actor($fixture), $channel, ['name' => '#beta-launch', 'description' => 'Beta only', 'visibility' => 'private']);

        $stored = $channel->fresh();
        expect($stored->title)->toBe('beta-launch');
        expect($stored->description)->toBe('Beta only');
        expect($stored->visibility)->toBe(ConversationVisibility::Private);
        expect($stored->updated_at->equalTo($updatedAt))->toBeTrue();
        expect(channelParticipantIds($stored))->toEqualCanonicalizing([$fixture['member']->id, $fixture['admin']->id]);
    })->with([
        'its creator' => [fn (array $fixture): User => $fixture['member']],
        'a stack admin' => [fn (array $fixture): User => $fixture['admin']],
    ]);

    it('refuses someone who is neither its creator nor an admin of its stack', function (Closure $actor): void {
        $fixture = stackFixture();
        $channel = Conversation::factory()->channel($fixture['admin'])->create(['title' => 'launch']);

        expect(fn () => updateChannelAs($actor($fixture), $channel, ['name' => 'renamed']))->toThrow(AuthorizationException::class);

        expect($channel->fresh()->title)->toBe('launch');
    })->with([
        'a member' => [fn (array $fixture): User => $fixture['member']],
        'an admin of another stack' => [fn (array $fixture): User => User::factory()->stackAdmin()->create()],
    ]);

    it('lets a channel keep its own name in another case, and refuses another channel\'s name', function (): void {
        ['member' => $person] = stackFixture();
        $channel = Conversation::factory()->channel($person)->create(['title' => 'launch']);
        Conversation::factory()->channel($person)->create(['title' => 'design']);

        updateChannelAs($person, $channel, ['name' => 'Launch']);
        expectValidationError(fn () => updateChannelAs($person, $channel, ['name' => 'DESIGN']), 'name');

        expect($channel->fresh()->title)->toBe('Launch');
    });

    it('refuses to change a chat', function (): void {
        ['member' => $person] = stackFixture();
        $chat = Conversation::factory()->chat($person)->create(['title' => 'Planning']);

        expectValidationError(fn () => app(UpdateChannel::class)->handle($person, $chat, ChannelData::from([
            'name' => 'renamed',
            'visibility' => 'public',
        ])), 'name');

        expect($chat->fresh()->title)->toBe('Planning');
        expect($chat->fresh()->visibility)->toBeNull();
    });
});

describe('ListPublicChannels action', function (): void {
    it('lists the stack\'s public channels by name with how many people are in each and whether the viewer is', function (): void {
        ['member' => $person, 'admin' => $colleague] = stackFixture();
        $colleaguesAgent = AiAgent::factory()->ownedBy($colleague)->create();
        Conversation::factory()->channel($colleague, $colleaguesAgent->user)->create(['title' => 'beta', 'description' => 'Beta talk']);
        Conversation::factory()->channel($person, $colleague)->create(['title' => 'Alpha']);
        Conversation::factory()->channel($colleague, $person)->private()->create(['title' => 'secret']);
        Conversation::factory()->chat($person, $colleague)->create(['title' => 'a chat']);
        Conversation::factory()->channel(User::factory()->create())->create(['title' => 'another-stack']);

        $channels = app(ListPublicChannels::class)->handle($person);

        expect($channels->pluck('name')->all())->toBe(['Alpha', 'beta']);
        expect($channels->pluck('people_count')->all())->toBe([2, 1]);
        expect($channels->pluck('joined')->all())->toBe([true, false]);
        expect($channels->pluck('description')->all())->toBe([null, 'Beta talk']);
    });
});

describe('JoinChannel action', function (): void {
    it('joins a public channel with what was posted before counted as read', function (): void {
        ['member' => $person, 'admin' => $colleague] = stackFixture();
        $channel = Conversation::factory()->channel($colleague)->create();
        ConversationMessage::factory()->from($colleague, $channel)->create();
        $latest = ConversationMessage::factory()->from($colleague, $channel)->create();

        app(JoinChannel::class)->handle($person, $channel->public_id);

        $participant = ConversationParticipant::query()->where('conversation_id', $channel->id)->where('user_id', $person->id)->sole();
        expect($participant->last_read_message_id)->toBe($latest->id);
    });

    it('changes nothing when the person is already in it', function (): void {
        ['member' => $person, 'admin' => $colleague] = stackFixture();
        $channel = Conversation::factory()->channel($colleague, $person)->create();

        app(JoinChannel::class)->handle($person, $channel->public_id);

        expect(channelParticipantIds($channel))->toEqualCanonicalizing([$colleague->id, $person->id]);
    });

    it('finds no channel that is private, in another stack, or not a channel', function (Closure $makeConversation): void {
        $fixture = stackFixture();
        $conversation = $makeConversation($fixture);

        expect(fn () => app(JoinChannel::class)->handle($fixture['member'], $conversation->public_id))->toThrow(ModelNotFoundException::class);

        expect($conversation->hasParticipant($fixture['member']))->toBeFalse();
    })->with([
        'a private channel' => [fn (array $fixture): Conversation => Conversation::factory()->channel($fixture['admin'])->private()->create()],
        'another stack\'s public channel' => [fn (array $fixture): Conversation => Conversation::factory()->channel(User::factory()->create())->create()],
        'a chat' => [fn (array $fixture): Conversation => Conversation::factory()->chat($fixture['admin'])->create()],
    ]);
});
