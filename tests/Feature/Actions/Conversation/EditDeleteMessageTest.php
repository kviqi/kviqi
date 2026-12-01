<?php

use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\Data\EditConversationMessageData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\DeleteConversationMessage;
use App\Actions\Conversation\EditConversationMessage;
use App\Actions\Conversation\GetConversation;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Todo\Data\TodoData;
use App\Enums\AgentRunStatus;
use App\Events\UserWorkspaceChanged;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationMessageReaction;
use App\Models\ConversationParticipant;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;

/**
 * `agentConversationFixture()` with a message from the agent, then one from the person as
 * `message`, and a colleague in the same stack.
 *
 * @return array<string, mixed>
 */
function ownMessageFixture(): array
{
    $fixture = agentConversationFixture();
    $fixture['agentMessage'] = ConversationMessage::factory()->from($fixture['agentUser'], $fixture['conversation'])->create(['body' => 'Which database?']);
    $fixture['message'] = ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create(['body' => 'Postgres.']);
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);

    return $fixture;
}

function editMessage(User $person, ConversationMessage $message, string $body): ConversationMessage
{
    return app(EditConversationMessage::class)->handle($person, $message, EditConversationMessageData::validateAndCreate(['body' => $body]));
}

/**
 * The person replies in the fixture's conversation, which queues a run of their agent.
 *
 * @param  array<string, mixed>  $fixture
 */
function replyAsPerson(array $fixture, string $body): ConversationMessage
{
    $reply = app(ReplyToConversation::class)->handle($fixture['user'], $fixture['conversation'], ReplyToConversationData::from(['body' => $body]));

    return ConversationMessage::query()->where('public_id', $reply->public_id)->sole();
}

/**
 * @return list<string>
 */
function threadBodies(AiRun $run): array
{
    return collect($run->fresh()->context_snapshot['thread'])->pluck('body')->all();
}

dataset('not the author', [
    'the person, on the agent\'s message' => [fn (array $fixture): array => [$fixture['user'], $fixture['agentMessage']]],
    'the agent, on its own message' => [fn (array $fixture): array => [$fixture['agentUser'], $fixture['agentMessage']]],
    'a colleague, on the person\'s message' => [fn (array $fixture): array => [$fixture['colleague'], $fixture['message']]],
    'a platform admin, on the person\'s message' => [fn (array $fixture): array => [
        User::factory()->create(['stack_id' => $fixture['stack']->id, 'is_admin' => true]),
        $fixture['message'],
    ]],
]);

describe('EditConversationMessage action', function (): void {
    it('changes the text and marks it edited, without starting an agent', function (): void {
        $fixture = ownMessageFixture();

        $edited = editMessage($fixture['user'], $fixture['message'], 'MySQL, actually.');

        expect($edited->body)->toBe('MySQL, actually.');
        expect($edited->edited_at)->not->toBeNull();
        expect($fixture['message']->fresh()->body)->toBe('MySQL, actually.');
        expect($fixture['message']->fresh()->edited_at)->not->toBeNull();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });

    it('changes nothing when the text is the same', function (): void {
        $fixture = ownMessageFixture();
        $updatedAt = $fixture['message']->fresh()->updated_at;
        $this->travel(1)->minute();

        $edited = editMessage($fixture['user'], $fixture['message'], 'Postgres.');

        expect($edited->edited_at)->toBeNull();
        expect($fixture['message']->fresh()->edited_at)->toBeNull();
        expect($fixture['message']->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
    });

    it('refuses anyone but the message\'s own author', function (Closure $actor): void {
        $fixture = ownMessageFixture();
        [$person, $message] = $actor($fixture);
        $body = $message->body;

        expect(fn () => editMessage($person, $message, 'Changed'))->toThrow(AuthorizationException::class);
        expect($message->fresh()->body)->toBe($body);
        expect($message->fresh()->edited_at)->toBeNull();
    })->with('not the author');

    it('gives a queued run the edited conversation, and leaves a running one alone', function (): void {
        $fixture = agentConversationFixture();
        $reply = replyAsPerson($fixture, 'Go with Postgres.');
        $run = agentRuns($fixture)->sole();

        editMessage($fixture['user'], $reply, 'Go with MySQL.');

        expect(threadBodies($run))->toBe(['Go with MySQL.']);

        $run->update(['status' => AgentRunStatus::Running]);
        editMessage($fixture['user'], $reply, 'Go with SQLite.');

        expect(threadBodies($run))->toBe(['Go with MySQL.']);
        expect(agentRuns($fixture)->count())->toBe(1);
    });

    it('tells the viewer which messages they can edit', function (): void {
        $fixture = ownMessageFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'], $fixture['colleague'])->create();
        foreach ([$fixture['user'], $fixture['agentUser'], $fixture['colleague']] as $author) {
            ConversationMessage::factory()->from($author, $chat)->create();
        }

        $messages = app(GetConversation::class)->handle($fixture['user'], $chat)->messages;

        expect(collect($messages)->pluck('can_edit')->all())->toBe([true, false, false]);
    });
});

describe('DeleteConversationMessage action', function (): void {
    it('deletes the person\'s own message with its reactions, without starting an agent', function (): void {
        $fixture = ownMessageFixture();
        ConversationMessageReaction::factory()->create(['message_id' => $fixture['message']->id, 'user_id' => $fixture['user']->id]);

        app(DeleteConversationMessage::class)->handle($fixture['user'], $fixture['message']);

        expect(ConversationMessage::query()->whereKey($fixture['message']->id)->exists())->toBeFalse();
        expect(ConversationMessageReaction::query()->where('message_id', $fixture['message']->id)->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });

    it('refuses anyone but the message\'s own author', function (Closure $actor): void {
        $fixture = ownMessageFixture();
        [$person, $message] = $actor($fixture);

        expect(fn () => app(DeleteConversationMessage::class)->handle($person, $message))->toThrow(AuthorizationException::class);
        expect(ConversationMessage::query()->whereKey($message->id)->exists())->toBeTrue();
    })->with('not the author');

    it('keeps a todo made from the message, without its link', function (): void {
        $fixture = ownMessageFixture();
        $todo = Todo::factory()->create(['user_id' => $fixture['user']->id, 'conversation_message_id' => $fixture['message']->id]);

        app(DeleteConversationMessage::class)->handle($fixture['user'], $fixture['message']);

        expect($todo->fresh()->conversation_message_id)->toBeNull();
        expect(TodoData::fromModel($todo->fresh())->message)->toBeNull();
    });

    it('moves a read marker on the message back, so nothing turns unread', function (): void {
        $fixture = ownMessageFixture();
        $marker = ConversationParticipant::query()
            ->where('conversation_id', $fixture['conversation']->id)
            ->where('user_id', $fixture['user']->id);
        $marker->update(['last_read_message_id' => $fixture['message']->id]);
        $unreadBefore = app(CountUnreadMessages::class)->handle($fixture['user']);

        app(DeleteConversationMessage::class)->handle($fixture['user'], $fixture['message']);

        expect($marker->value('last_read_message_id'))->toBe($fixture['agentMessage']->id);
        expect(app(CountUnreadMessages::class)->handle($fixture['user']))->toBe($unreadBefore);
    });

    it('refreshes the others\' inbox only when the deleted message was the latest', function (): void {
        $fixture = ownMessageFixture();
        $latest = ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        $subjectsOf = function (ConversationMessage $message) use ($fixture): array {
            Event::fake([UserWorkspaceChanged::class]);

            app(DeleteConversationMessage::class)->handle($fixture['user'], $message);

            return Event::dispatched(UserWorkspaceChanged::class)->map(fn (array $event): string => $event[0]->subject)->unique()->values()->all();
        };

        expect($subjectsOf($fixture['message']))->toBe([BroadcastConversationChange::MESSAGES]);
        expect($subjectsOf($latest))->toBe([BroadcastConversationChange::CONVERSATION]);
    });

    it('gives a queued run the conversation without the message', function (): void {
        $fixture = agentConversationFixture();
        $first = replyAsPerson($fixture, 'Go with Postgres.');
        replyAsPerson($fixture, 'Actually, compare it with MySQL first.');
        $run = agentRuns($fixture)->sole();

        app(DeleteConversationMessage::class)->handle($fixture['user'], $first);

        expect(threadBodies($run))->toBe(['Actually, compare it with MySQL first.']);
        expect(agentRuns($fixture)->count())->toBe(1);
    });
});
