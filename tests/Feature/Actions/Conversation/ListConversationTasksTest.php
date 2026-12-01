<?php

use App\Actions\Conversation\ListConversationTasks;
use App\Enums\ContainerVisibility;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;

/**
 * A member invited to the task fixture's container, in a chat with their agent Frank, with a
 * message in it as `message`.
 *
 * @return array<string, mixed>
 */
function conversationTasksFixture(): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $fixture['container']->users()->attach($member);

        return $member;
    });
    $fixture['chat'] = Conversation::factory()->chat($fixture['owner'], $fixture['agent']->user)->create();
    $fixture['message'] = ConversationMessage::factory()->from($fixture['owner'], $fixture['chat'])->create();

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $attributes
 */
function taskMadeFrom(array $fixture, ConversationMessage $message, array $attributes = []): Task
{
    return Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['source_message_id' => $message->id, ...$attributes]);
}

/**
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function listedConversationTaskIds(array $fixture): array
{
    return app(ListConversationTasks::class)->handle($fixture['owner'], $fixture['chat'])->pluck('public_id')->all();
}

describe('ListConversationTasks action', function (): void {
    it('lists the tasks made from this conversation, newest first, with their status', function (): void {
        $fixture = conversationTasksFixture();
        $older = taskMadeFrom($fixture, $fixture['message']);
        $newer = taskMadeFrom($fixture, ConversationMessage::factory()->from($fixture['agent']->user, $fixture['chat'])->create());
        $otherChat = Conversation::factory()->chat($fixture['owner'], $fixture['agent']->user)->create();
        taskMadeFrom($fixture, ConversationMessage::factory()->from($fixture['owner'], $otherChat)->create());
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $listed = app(ListConversationTasks::class)->handle($fixture['owner'], $fixture['chat']);

        expect($listed->pluck('public_id')->all())->toBe([$newer->public_id, $older->public_id]);
        expect($listed->first()->status->key)->toBe($fixture['open']->key);
    });

    it('leaves out tasks the person cannot see', function (): void {
        $fixture = conversationTasksFixture();
        $visible = taskMadeFrom($fixture, $fixture['message']);
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
        Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create(['source_message_id' => $fixture['message']->id]);

        expect(listedConversationTaskIds($fixture))->toBe([$visible->public_id]);
    });

    it('shows at most the latest twenty', function (): void {
        $fixture = conversationTasksFixture();
        $tasks = collect(range(1, ListConversationTasks::LIMIT + 1))->map(fn (): Task => taskMadeFrom($fixture, $fixture['message']));

        expect(listedConversationTaskIds($fixture))->toBe($tasks->reverse()->take(ListConversationTasks::LIMIT)->pluck('public_id')->values()->all());
    });
});
