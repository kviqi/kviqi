<?php

use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;

/**
 * `agentConversationFixture()` with one message from the agent, and a colleague in the same stack.
 *
 * @return array<string, mixed>
 */
function conversationAccessFixture(): array
{
    $fixture = agentConversationFixture();
    ConversationMessage::factory()->from($fixture['agentUser'], $fixture['conversation'])->create();
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function platformAdminIn(array $fixture): User
{
    return User::factory()->create(['stack_id' => $fixture['stack']->id, 'is_admin' => true]);
}

/**
 * The id of the last message the fixture's person has read.
 *
 * @param  array<string, mixed>  $fixture
 */
function readMarker(array $fixture): ?int
{
    return ConversationParticipant::query()
        ->where('conversation_id', $fixture['conversation']->id)
        ->where('user_id', $fixture['user']->id)
        ->value('last_read_message_id');
}

/**
 * A run of the person's agent that answers in their conversation, about a task the
 * whole stack can see.
 *
 * @param  array<string, mixed>  $fixture
 */
function conversationRun(array $fixture): AiRun
{
    $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);

    return AiRun::factory()->create([
        'stack_id' => $fixture['user']->stack_id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['user']->id,
        'task_id' => $fixture['task']->id,
        'conversation_id' => $fixture['conversation']->id,
    ]);
}

dataset('outsiders', [
    'a colleague in the same stack' => [fn (array $fixture): User => $fixture['colleague']],
    'someone in another stack' => [fn (array $fixture): User => User::factory()->create()],
    'a platform admin' => [fn (array $fixture): User => platformAdminIn($fixture)],
]);

describe('inbox access over the API', function (): void {
    it('lists and shows a conversation to its participant', function (): void {
        $fixture = conversationAccessFixture();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->getJson(route('api.conversations.index'))
            ->assertOk()
            ->assertJsonPath('*.public_id', [$fixture['conversation']->public_id]);
        $this->getJson(route('api.conversations.show', $fixture['conversation']))
            ->assertOk()
            ->assertJsonPath('conversation.public_id', $fixture['conversation']->public_id)
            ->assertJsonCount(1, 'messages');
    });

    it('hides a conversation from everyone else', function (Closure $outsider): void {
        $fixture = conversationAccessFixture();
        $outsider = $outsider($fixture);
        Sanctum::actingAs($outsider, ['*']);

        $this->getJson(route('api.conversations.index'))->assertOk()->assertJsonCount(0);
        $this->getJson(route('api.conversations.show', $fixture['conversation']))->assertNotFound();
        $this->postJson(route('api.conversations.read', $fixture['conversation']))->assertNotFound();
        $this->postJson(route('api.conversations.messages.store', $fixture['conversation']), ['body' => 'Hello'])->assertNotFound();

        expect($fixture['conversation']->messages()->count())->toBe(1);
        expect(AiRun::query()->withoutGlobalScope('stack')->where('requested_by', $outsider->id)->exists())->toBeFalse();
    })->with('outsiders');

    it('marks a conversation as read', function (): void {
        $fixture = conversationAccessFixture();
        $this->travel(1)->minute();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson(route('api.conversations.read', $fixture['conversation']))->assertNoContent();

        expect(readMarker($fixture))->toBe($fixture['conversation']->messages()->sole()->id);
    });
});

/**
 * `conversationAccessFixture()` with a chat between the person and their agent as `chat`.
 *
 * @return array<string, mixed>
 */
function chatAccessFixture(): array
{
    $fixture = conversationAccessFixture();
    $fixture['chat'] = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'])->create(['title' => 'Database choice']);

    return $fixture;
}

describe('chat access over the API', function (): void {
    it('lets a person start, rename and leave a chat with their agent', function (): void {
        $fixture = conversationAccessFixture();
        Sanctum::actingAs($fixture['user'], ['*']);

        $publicId = $this->postJson(route('api.conversations.chats.store'), ['agent_public_id' => $fixture['agent']->public_id])
            ->assertCreated()
            ->assertJsonPath('kind', 'chat')
            ->json('public_id');
        $chat = Conversation::query()->where('public_id', $publicId)->sole();

        $this->patchJson(route('api.conversations.update', $chat), ['title' => 'Database choice'])
            ->assertOk()
            ->assertJsonPath('title', 'Database choice');
        $this->deleteJson(route('api.conversations.destroy', $chat))->assertNoContent();

        expect(Conversation::query()->whereKey($chat->id)->exists())->toBeFalse();
    });

    it('rejects an agent the person cannot use with 422', function (): void {
        $fixture = conversationAccessFixture();
        $colleaguesAgent = AiAgent::factory()->ownedBy($fixture['colleague'])->create();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson(route('api.conversations.chats.store'), ['agent_public_id' => $colleaguesAgent->public_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('agent_public_id');
    });

    it('does not let an agent start a chat, with 403', function (): void {
        $fixture = conversationAccessFixture();
        Sanctum::actingAs($fixture['agentUser'], ['*']);

        $this->postJson(route('api.conversations.chats.store'), ['agent_public_id' => $fixture['agent']->public_id])->assertForbidden();

        expect(Conversation::query()->where('kind', ConversationKind::Chat->value)->exists())->toBeFalse();
    });

    it('hides a chat from everyone else with 404', function (Closure $outsider): void {
        $fixture = chatAccessFixture();
        Sanctum::actingAs($outsider($fixture), ['*']);

        $this->getJson(route('api.conversations.show', $fixture['chat']))->assertNotFound();
        $this->patchJson(route('api.conversations.update', $fixture['chat']), ['title' => 'Mine now'])->assertNotFound();
        $this->deleteJson(route('api.conversations.destroy', $fixture['chat']))->assertNotFound();

        expect($fixture['chat']->fresh()->title)->toBe('Database choice');
        expect($fixture['chat']->participants()->count())->toBe(2);
    })->with('outsiders');

    it('refuses to rename or leave a direct conversation with 403', function (): void {
        $fixture = conversationAccessFixture();
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->patchJson(route('api.conversations.update', $fixture['conversation']), ['title' => 'Database choice'])->assertForbidden();
        $this->deleteJson(route('api.conversations.destroy', $fixture['conversation']))->assertForbidden();

        expect($fixture['conversation']->fresh()->title)->toBeNull();
        expect($fixture['conversation']->hasParticipant($fixture['user']))->toBeTrue();
    });
});

describe('inbox access on the web', function (): void {
    it('hides a conversation from everyone else', function (Closure $outsider): void {
        $fixture = conversationAccessFixture();
        $this->actingAs($outsider($fixture));

        $this->get(route('inbox.show', $fixture['conversation']))->assertNotFound();
        $this->post(route('inbox.read', $fixture['conversation']))->assertNotFound();
        $this->post(route('inbox.messages.store', $fixture['conversation']), ['body' => 'Hello'])->assertNotFound();
    })->with('outsiders');

    it('marks a conversation as read', function (): void {
        $fixture = conversationAccessFixture();
        $this->travel(1)->minute();

        $this->actingAs($fixture['user'])
            ->post(route('inbox.read', $fixture['conversation']))
            ->assertNoContent();

        expect(readMarker($fixture))->toBe($fixture['conversation']->messages()->sole()->id);
    });

    it('shares the unread count with every page', function (): void {
        $fixture = conversationAccessFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        ConversationMessage::factory()->from($fixture['agentUser'], $fixture['conversation'])->create();

        $this->actingAs($fixture['user'])
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('inbox_unread_count', 2));
    });
});

describe('a run that answers in a conversation', function (): void {
    it('is visible to its requester', function (): void {
        $fixture = conversationAccessFixture();
        $run = conversationRun($fixture);
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->getJson(route('api.agent-runs.show', $run))->assertOk()->assertJsonPath('public_id', $run->public_id);
        $this->getJson(route('api.agent-runs.events', $run))->assertOk();
    });

    it('is hidden from a task viewer and a platform admin', function (Closure $outsider): void {
        $fixture = conversationAccessFixture();
        $run = conversationRun($fixture);
        $outsider = $outsider($fixture);
        Sanctum::actingAs($outsider, ['*']);

        $this->getJson(route('api.agent-runs.show', $run))->assertNotFound();
        $this->getJson(route('api.agent-runs.events', $run))->assertNotFound();
        $this->postJson(route('api.agent-runs.cancel', $run))->assertNotFound();
        $this->actingAs($outsider)->get(route('agent-runs.events', $run))->assertNotFound();
        $this->actingAs($outsider)->post(route('agent-runs.cancel', $run))->assertNotFound();

        expect($run->fresh()->status)->toBe(AgentRunStatus::Queued);
        $run->update(['conversation_id' => null]);
        Sanctum::actingAs($outsider, ['*']);
        $this->getJson(route('api.agent-runs.show', $run))->assertOk();
    })->with([
        'a colleague who can see the task' => [fn (array $fixture): User => $fixture['colleague']],
        'a platform admin' => [fn (array $fixture): User => platformAdminIn($fixture)],
    ]);
});

/**
 * `conversationAccessFixture()` with a message from the person as `message`, after the agent's one as `agentMessage`.
 *
 * @return array<string, mixed>
 */
function messageActionsFixture(): array
{
    $fixture = conversationAccessFixture();
    $fixture['agentMessage'] = $fixture['conversation']->messages()->sole();
    $fixture['message'] = ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create(['body' => 'Postgres.']);

    return $fixture;
}

describe('message actions over the API', function (): void {
    it('lets a participant react to, edit, make a todo from, and delete their message', function (): void {
        $fixture = messageActionsFixture();
        $route = fn (string $name) => route($name, [$fixture['conversation'], $fixture['message']]);
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson($route('api.conversations.messages.reactions.store'), ['emoji' => '👍'])
            ->assertSuccessful()
            ->assertJsonPath('reactions.0.emoji', '👍');
        $this->patchJson($route('api.conversations.messages.update'), ['body' => 'MySQL.'])
            ->assertOk()
            ->assertJsonPath('body', 'MySQL.');
        $this->postJson($route('api.conversations.messages.todo.store'), [])
            ->assertSuccessful()
            ->assertJsonPath('message.public_id', $fixture['message']->public_id);
        $this->deleteJson($route('api.conversations.messages.destroy'))->assertNoContent();

        expect(ConversationMessage::query()->whereKey($fixture['message']->id)->exists())->toBeFalse();
    });

    it('hides a conversation\'s messages from everyone else with 404', function (Closure $outsider): void {
        $fixture = messageActionsFixture();
        $route = fn (string $name) => route($name, [$fixture['conversation'], $fixture['message']]);
        Sanctum::actingAs($outsider($fixture), ['*']);

        $this->postJson($route('api.conversations.messages.reactions.store'), ['emoji' => '👍'])->assertNotFound();
        $this->patchJson($route('api.conversations.messages.update'), ['body' => 'Mine now'])->assertNotFound();
        $this->postJson($route('api.conversations.messages.todo.store'), [])->assertNotFound();
        $this->deleteJson($route('api.conversations.messages.destroy'))->assertNotFound();

        expect($fixture['message']->fresh()->body)->toBe('Postgres.');
        expect($fixture['message']->reactions()->exists())->toBeFalse();
    })->with('outsiders');

    it('does not find a message through another conversation, with 404', function (): void {
        $fixture = messageActionsFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'])->create();
        $route = fn (string $name) => route($name, [$chat, $fixture['message']]);
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->postJson($route('api.conversations.messages.reactions.store'), ['emoji' => '👍'])->assertNotFound();
        $this->patchJson($route('api.conversations.messages.update'), ['body' => 'Changed'])->assertNotFound();
        $this->postJson($route('api.conversations.messages.todo.store'), [])->assertNotFound();
        $this->deleteJson($route('api.conversations.messages.destroy'))->assertNotFound();

        expect($fixture['message']->fresh()->body)->toBe('Postgres.');
    });

    it('refuses to edit or delete a message the person did not write, with 403', function (Closure $makeMessage): void {
        $fixture = messageActionsFixture();
        [$conversation, $message] = $makeMessage($fixture);
        $body = $message->body;
        Sanctum::actingAs($fixture['user'], ['*']);

        $this->patchJson(route('api.conversations.messages.update', [$conversation, $message]), ['body' => 'Changed'])->assertForbidden();
        $this->deleteJson(route('api.conversations.messages.destroy', [$conversation, $message]))->assertForbidden();

        expect($message->fresh()->body)->toBe($body);
    })->with([
        'the agent\'s message' => [fn (array $fixture): array => [$fixture['conversation'], $fixture['agentMessage']]],
        'a colleague\'s message' => [function (array $fixture): array {
            $chat = Conversation::factory()->chat($fixture['user'], $fixture['colleague'])->create();

            return [$chat, ConversationMessage::factory()->from($fixture['colleague'], $chat)->create()];
        }],
    ]);

    it('does not let an agent react, with 403', function (): void {
        $fixture = messageActionsFixture();
        Sanctum::actingAs($fixture['agentUser'], ['*']);

        $this->postJson(route('api.conversations.messages.reactions.store', [$fixture['conversation'], $fixture['message']]), ['emoji' => '👍'])
            ->assertForbidden();

        expect($fixture['message']->reactions()->exists())->toBeFalse();
    });
});
