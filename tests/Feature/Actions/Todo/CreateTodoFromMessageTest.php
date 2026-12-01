<?php

use App\Actions\Conversation\LeaveChat;
use App\Actions\Todo\CreateTodoFromMessage;
use App\Actions\Todo\Data\CreateTodoFromMessageData;
use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\ListTodos;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * `agentConversationFixture()` with the agent, named Frank, asking a question as `message`.
 *
 * @return array<string, mixed>
 */
function messageTodoFixture(string $body = "Postgres handles the JSON columns better,\n\nand we already run it for billing, so I would pick it over MySQL."): array
{
    $fixture = agentConversationFixture();
    $fixture['agentUser']->update(['name' => 'Frank']);
    $fixture['message'] = ConversationMessage::factory()->from($fixture['agentUser'], $fixture['conversation'])->create(['body' => $body]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $input
 */
function todoFromMessage(User $person, ConversationMessage $message, array $input = []): TodoData
{
    return app(CreateTodoFromMessage::class)->handle($person, $message->load('author'), CreateTodoFromMessageData::validateAndCreate($input));
}

describe('CreateTodoFromMessage action', function (): void {
    it('makes a reminder titled with the author and the start of the message, linked back to it', function (): void {
        $fixture = messageTodoFixture();
        $remindAt = now()->addMinutes(20)->startOfSecond();

        $todo = todoFromMessage($fixture['user'], $fixture['message'], ['remind_at' => $remindAt->toIso8601String()]);

        expect($todo->title)->toBe('Frank: Postgres handles the JSON columns better, and we already run it for billi...');
        expect($todo->description)->toBeNull();
        expect($todo->task)->toBeNull();
        expect($todo->message?->toArray())->toBe([
            'public_id' => $fixture['message']->public_id,
            'conversation_public_id' => $fixture['conversation']->public_id,
            'label' => 'Frank',
            'author_name' => 'Frank',
            'body_excerpt' => 'Postgres handles the JSON columns better, and we already run it for billing, so I would pick it over MySQL.',
        ]);
        $row = Todo::query()->where('public_id', $todo->public_id)->sole();
        expect($row->user_id)->toBe($fixture['user']->id);
        expect($row->conversation_message_id)->toBe($fixture['message']->id);
        expect($row->remind_at->equalTo($remindAt))->toBeTrue();
    });

    it('keeps a short message whole in the title', function (): void {
        $fixture = messageTodoFixture('Postgres or MySQL?');

        expect(todoFromMessage($fixture['user'], $fixture['message'])->title)->toBe('Frank: Postgres or MySQL?');
    });

    it('uses the title and note the person gives, and labels a chat message with the chat\'s title', function (): void {
        $fixture = messageTodoFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'])->create(['title' => 'Database choice']);
        $message = ConversationMessage::factory()->from($fixture['agentUser'], $chat)->create();

        $todo = todoFromMessage($fixture['user'], $message, ['title' => 'Decide on the database', 'description' => 'Ask Anna about billing first.']);

        expect($todo->title)->toBe('Decide on the database');
        expect($todo->description)->toBe('Ask Anna about billing first.');
        expect($todo->message?->label)->toBe('Database choice');
    });

    it('rejects a reminder that is not in the future', function (): void {
        expectValidationError(
            fn () => CreateTodoFromMessageData::validate(['remind_at' => now()->subMinute()->toIso8601String()]),
            'remind_at',
        );
    });

    it('allows one open todo per message, and another once that one is done', function (): void {
        $fixture = messageTodoFixture();
        $first = todoFromMessage($fixture['user'], $fixture['message']);

        expect(fn () => todoFromMessage($fixture['user'], $fixture['message']))->toThrow(ValidationException::class);

        Todo::query()->where('public_id', $first->public_id)->update(['completed_at' => now()]);
        todoFromMessage($fixture['user'], $fixture['message']);

        expect(Todo::query()->where('conversation_message_id', $fixture['message']->id)->count())->toBe(2);
    });

    it('never takes the place of the person\'s todo for the task the message is about', function (): void {
        $fixture = messageTodoFixture();
        $fixture['message']->update(['task_id' => $fixture['task']->id]);
        $taskTodo = Todo::factory()->linkedToTask($fixture['task'])->create(['user_id' => $fixture['user']->id]);

        $todo = todoFromMessage($fixture['user'], $fixture['message']);

        expect($todo->task)->toBeNull();
        expect(Todo::query()->where('public_id', $todo->public_id)->sole()->task_id)->toBeNull();
        expect($taskTodo->fresh()->task_id)->toBe($fixture['task']->id);
    });

    it('stops linking to the message once the person leaves the chat, and keeps the todo', function (): void {
        $fixture = messageTodoFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'], $colleague)->create();
        $message = ConversationMessage::factory()->from($fixture['agentUser'], $chat)->create();
        $todo = todoFromMessage($fixture['user'], $message, ['title' => 'Decide on the database']);

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        $listed = app(ListTodos::class)->handle($fixture['user'], ListTodosData::from([]))->firstWhere('public_id', $todo->public_id);
        expect($listed->title)->toBe('Decide on the database');
        expect($listed->message)->toBeNull();
        expect(Todo::query()->where('public_id', $todo->public_id)->sole()->conversation_message_id)->toBeNull();
    });
});
