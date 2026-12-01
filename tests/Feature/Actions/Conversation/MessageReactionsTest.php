<?php

use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\Data\ConversationMessageData;
use App\Actions\Conversation\Data\ToggleMessageReactionData;
use App\Actions\Conversation\GetConversation;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Actions\Conversation\ToggleMessageReaction;
use App\Events\UserWorkspaceChanged;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationMessageReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

/**
 * A chat between the person, a colleague and the person's agent, with one message from the person.
 *
 * @return array<string, mixed>
 */
function reactionFixture(): array
{
    $fixture = agentConversationFixture();
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['chat'] = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'], $fixture['colleague'])->create();
    $fixture['message'] = ConversationMessage::factory()->from($fixture['user'], $fixture['chat'])->create();

    return $fixture;
}

/**
 * Toggle the reaction, and return the message as the person then sees it.
 */
function toggleReaction(User $person, ConversationMessage $message, string $emoji): ConversationMessageData
{
    return app(BuildConversationData::class)->message(
        app(ToggleMessageReaction::class)->handle($person, $message, ToggleMessageReactionData::validateAndCreate(['emoji' => $emoji])),
        $person,
    );
}

/**
 * The reactions on the fixture's message, as the person sees them when they open the chat.
 *
 * @param  array<string, mixed>  $fixture
 * @return list<array<string, mixed>>
 */
function reactionPills(array $fixture): array
{
    $messages = app(GetConversation::class)->handle($fixture['user'], $fixture['chat'])->messages;

    return collect($messages)->firstWhere('public_id', $fixture['message']->public_id)->toArray()['reactions'];
}

describe('ToggleMessageReaction action', function (): void {
    it('adds the person\'s reaction, and takes it away on the second click', function (): void {
        $fixture = reactionFixture();

        $added = toggleReaction($fixture['colleague'], $fixture['message'], '👍');

        expect($added->toArray()['reactions'])->toBe([
            ['emoji' => '👍', 'count' => 1, 'reacted_by_viewer' => true, 'names' => [$fixture['colleague']->name]],
        ]);
        expect($fixture['message']->reactions()->count())->toBe(1);

        $removed = toggleReaction($fixture['colleague'], $fixture['message'], '👍');

        expect($removed->reactions)->toBe([]);
        expect($fixture['message']->reactions()->exists())->toBeFalse();
    });

    it('lets a person react with several different emoji', function (): void {
        $fixture = reactionFixture();

        toggleReaction($fixture['colleague'], $fixture['message'], '👍');
        $message = toggleReaction($fixture['colleague'], $fixture['message'], '🎉');

        expect(collect($message->toArray()['reactions'])->pluck('emoji')->all())->toBe(['👍', '🎉']);
        expect($fixture['message']->reactions()->count())->toBe(2);
    });

    it('accepts one emoji, including ones built from several code points', function (string $emoji): void {
        expect(ToggleMessageReactionData::validateAndCreate(['emoji' => $emoji])->emoji)->toBe($emoji);
    })->with([
        'with a skin tone' => ['👍🏽'],
        'with a variation selector' => ['❤️'],
        'joined with a zero-width joiner' => ['🧑‍💻'],
        'a flag' => ['🇩🇰'],
    ]);

    it('rejects anything but a single emoji', function (string $emoji): void {
        expectValidationError(fn () => ToggleMessageReactionData::validate(['emoji' => $emoji]), 'emoji');
    })->with([
        'nothing' => [''],
        'text' => ['ab'],
        'two emoji' => ['👍🎉'],
        'one emoji over 32 bytes' => ['👨🏽‍👩🏽‍👧🏽‍👦🏽'],
    ]);

    it('lets the people in the chat react, but not its agent', function (): void {
        $fixture = reactionFixture();
        $message = $fixture['message']->load('conversation');

        expect(Gate::forUser($fixture['colleague'])->allows('react', $message))->toBeTrue();
        expect(Gate::forUser($fixture['agentUser'])->allows('react', $message))->toBeFalse();
    });

    it('tells the others to refresh only the messages, not their inbox', function (): void {
        $fixture = reactionFixture();
        Event::fake([UserWorkspaceChanged::class]);

        toggleReaction($fixture['colleague'], $fixture['message'], '👍');

        Event::assertDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->subject === BroadcastConversationChange::MESSAGES
            && $event->publicId === $fixture['chat']->public_id);
        Event::assertNotDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->subject === BroadcastConversationChange::CONVERSATION);
    });

    it('treats a message deleted while the reaction is saved as gone, not as an error', function (): void {
        $fixture = reactionFixture();
        $message = $fixture['message']->load('conversation');
        ConversationMessage::query()->whereKey($message->id)->delete();

        expect(fn () => toggleReaction($fixture['colleague'], $message, '👍'))->toThrow(ModelNotFoundException::class);
        expect(ConversationMessageReaction::query()->where('message_id', $message->id)->exists())->toBeFalse();
    });

    it('is not activity: no agent starts, and the chat keeps its place and unread counts', function (): void {
        $fixture = reactionFixture();
        ConversationMessage::factory()->from($fixture['colleague'], $fixture['chat'])->create();
        $updatedAt = $fixture['chat']->fresh()->updated_at;
        $unread = fn (): array => [
            app(CountUnreadMessages::class)->handle($fixture['user']),
            app(CountUnreadMessages::class)->handle($fixture['colleague']),
        ];
        $unreadBefore = $unread();
        $this->travel(5)->minutes();

        toggleReaction($fixture['colleague'], $fixture['message'], '👍');
        toggleReaction($fixture['user'], $fixture['message'], '🎉');

        expect($unread())->toBe($unreadBefore);
        expect($fixture['chat']->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });
});

describe('reactions on a message', function (): void {
    it('groups them by emoji in the order each was first used, with counts and the viewer\'s own', function (): void {
        $fixture = reactionFixture();
        $react = fn (User $person, string $emoji) => ConversationMessageReaction::factory()
            ->create(['message_id' => $fixture['message']->id, 'user_id' => $person->id, 'emoji' => $emoji]);
        $react($fixture['colleague'], '🎉');
        $react($fixture['user'], '👍');
        $react($fixture['colleague'], '👍');

        expect(reactionPills($fixture))->toBe([
            ['emoji' => '🎉', 'count' => 1, 'reacted_by_viewer' => false, 'names' => [$fixture['colleague']->name]],
            ['emoji' => '👍', 'count' => 2, 'reacted_by_viewer' => true, 'names' => [$fixture['user']->name, $fixture['colleague']->name]],
        ]);
    });

    it('names at most 10 people, and counts them all', function (): void {
        $fixture = reactionFixture();
        $people = User::factory()->count(12)->create(['stack_id' => $fixture['stack']->id]);
        foreach ($people as $person) {
            ConversationMessageReaction::factory()->create(['message_id' => $fixture['message']->id, 'user_id' => $person->id, 'emoji' => '👍']);
        }

        $pill = reactionPills($fixture)[0];

        expect($pill['count'])->toBe(12);
        expect($pill['names'])->toBe($people->take(10)->pluck('name')->all());
    });

    it('reads reactions for many messages in the same number of queries as for few', function (): void {
        $queriesFor = function (int $messageCount): int {
            $fixture = reactionFixture();
            ConversationMessage::factory()->from($fixture['colleague'], $fixture['chat'])->count($messageCount - 1)->create();
            foreach ($fixture['chat']->messages()->get() as $message) {
                ConversationMessageReaction::factory()->create(['message_id' => $message->id, 'user_id' => $fixture['colleague']->id, 'emoji' => '👍']);
                ConversationMessageReaction::factory()->create(['message_id' => $message->id, 'user_id' => $fixture['user']->id, 'emoji' => '🎉']);
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $messages = app(GetConversation::class)->handle($fixture['user'], $fixture['chat'])->messages;
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            expect($messages)->toHaveCount($messageCount);
            expect(collect($messages)->every(fn (ConversationMessageData $message): bool => count($message->reactions) === 2))->toBeTrue();

            return $queries;
        };

        expect($queriesFor(8))->toBe($queriesFor(2));
    });
});
