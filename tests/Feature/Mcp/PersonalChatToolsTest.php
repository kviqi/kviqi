<?php

use App\Enums\ContainerType;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\ListChats;
use App\Mcp\Tools\Personal\ListConversations;
use App\Mcp\Tools\Personal\StartChat;
use App\Mcp\Tools\Personal\UpdateChatTasks;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;

describe('start_chat', function (): void {
    it('starts a chat in a sprint about the tasks given', function (): void {
        $fixture = containerChatFixture(ContainerType::Sprint);
        $second = containerChatTask($fixture);

        PersonalServer::actingAs($fixture['member'])
            ->tool(StartChat::class, [
                'agent' => $fixture['agent']->public_id,
                'container' => $fixture['container']->public_id,
                'tasks' => [$fixture['task']->public_id, $second->public_id],
                'body' => 'What should we do first?',
            ])
            ->assertOk()
            ->assertStructuredContentPath('kind', 'chat')
            ->assertStructuredContentPath('container.public_id', $fixture['container']->public_id)
            ->assertStructuredContentPath('attached_task_count', 2);

        $chat = Conversation::query()->where('created_by', $fixture['member']->id)->sole();
        expect($chat->container_id)->toBe($fixture['container']->id);
        expect($chat->attachedTasks()->pluck('tasks.id')->all())->toEqualCanonicalizing([$fixture['task']->id, $second->id]);
        expect($chat->messages()->sole()->body)->toBe('What should we do first?');
    });

    it('does not start a chat in a container or about a task the person cannot see', function (Closure $input, string $error): void {
        $fixture = containerChatFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(StartChat::class, ['agent' => $fixture['agent']->public_id, ...$input($fixture)])
            ->assertHasErrors([$error]);

        expect(Conversation::query()->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
    })->with([
        'a hidden task' => [fn (array $fixture): array => ['tasks' => [$fixture['hiddenTask']->public_id]], 'One or more tasks are not visible to you.'],
        'a hidden container' => [fn (array $fixture): array => ['container' => $fixture['hiddenTask']->container()->value('public_id')], 'The selected container is not visible to you.'],
    ]);
});

describe('list_chats', function (): void {
    it('lists the person\'s chats in a container, which list_conversations leaves out', function (): void {
        $fixture = containerChatFixture();
        $inContainer = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $plain = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(ListChats::class, ['container' => $fixture['container']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('chats.0.public_id', $inContainer->public_id)
            ->assertDontSee($plain->public_id);
        $server->tool(ListChats::class, ['agent' => $fixture['agent']->public_id])
            ->assertOk()
            ->assertSee([$inContainer->public_id, $plain->public_id]);
        $server->tool(ListConversations::class, [])
            ->assertOk()
            ->assertSee($plain->public_id)
            ->assertDontSee($inContainer->public_id);
    });

    it('does not list chats in a container the person cannot see, nor with an agent they cannot use', function (): void {
        $fixture = containerChatFixture();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(ListChats::class, ['container' => $fixture['hiddenTask']->container()->value('public_id')])
            ->assertHasErrors(['is visible to you']);
        $server->tool(ListChats::class, ['agent' => AiAgent::factory()->ownedBy($fixture['user'])->create()->public_id])
            ->assertHasErrors(['The selected agent is not available.']);
    });
});

describe('update_chat_tasks', function (): void {
    it('adds and takes away the tasks of a chat the person started', function (): void {
        $fixture = containerChatFixture();
        $added = containerChatTask($fixture);
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $chat->attachedTasks()->attach($fixture['task']->id);

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateChatTasks::class, ['conversation' => $chat->public_id, 'add' => [$added->public_id], 'remove' => [$fixture['task']->public_id]])
            ->assertOk()
            ->assertStructuredContentPath('tasks.0.public_id', $added->public_id);

        expect($chat->attachedTasks()->pluck('tasks.id')->all())->toBe([$added->id]);
    });

    it('refuses a task the person cannot see, and no change at all', function (): void {
        $fixture = containerChatFixture();
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(UpdateChatTasks::class, ['conversation' => $chat->public_id, 'add' => [$fixture['hiddenTask']->public_id]])
            ->assertHasErrors(['One or more tasks are not visible to you.']);
        $server->tool(UpdateChatTasks::class, ['conversation' => $chat->public_id])
            ->assertHasErrors(['Add or remove at least one task.']);

        expect($chat->attachedTasks()->exists())->toBeFalse();
    });

    it('lets only the person who started the chat change its tasks', function (): void {
        $fixture = containerChatFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($colleague);
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user, $colleague)->create();
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($outsider);

        PersonalServer::actingAs($colleague)
            ->tool(UpdateChatTasks::class, ['conversation' => $chat->public_id, 'add' => [$fixture['task']->public_id]])
            ->assertHasErrors(['This action is unauthorized.']);
        PersonalServer::actingAs($outsider)
            ->tool(UpdateChatTasks::class, ['conversation' => $chat->public_id, 'add' => [$fixture['task']->public_id]])
            ->assertHasErrors(['is visible to you']);

        expect($chat->attachedTasks()->exists())->toBeFalse();
    });
});
