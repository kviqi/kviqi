<?php

use App\Actions\Conversation\DeleteConversationMessage;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Task\CreateTaskFromMessage;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\GetTask;
use App\Actions\Task\ListTasks;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Events\UserWorkspaceChanged;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A member invited to the task fixture's container, in a chat with their agent Frank and a stack
 * admin, with a message of their own as `message`.
 *
 * @return array<string, mixed>
 */
function messageTaskFixture(): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $fixture['container']->users()->attach($member);

        return $member;
    });
    $fixture['member'] = $fixture['owner'];
    $fixture['agentUser'] = $fixture['agent']->user;
    $fixture['chat'] = Conversation::factory()->chat($fixture['member'], $fixture['agentUser'])->create(['title' => 'Database choice']);
    $fixture['message'] = ConversationMessage::factory()->from($fixture['member'], $fixture['chat'])->create(['body' => 'Let us go with Postgres.']);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function taskFromMessage(User $person, ConversationMessage $message, Container $container, array $overrides = []): TaskData
{
    return app(CreateTaskFromMessage::class)->handle($person, $message->load('conversation'), createTaskData($container, $overrides));
}

describe('CreateTaskFromMessage action', function (): void {
    it('creates the task in the container, linked back to the message', function (): void {
        $fixture = messageTaskFixture();

        $result = taskFromMessage($fixture['member'], $fixture['message'], $fixture['container'], ['title' => 'Switch to Postgres']);

        $task = Task::query()->where('public_id', $result->public_id)->sole();
        expect($task->container_id)->toBe($fixture['container']->id);
        expect($task->title)->toBe('Switch to Postgres');
        expect($task->source_message_id)->toBe($fixture['message']->id);
        expect($result->source_message?->toArray())->toBe([
            'conversation_public_id' => $fixture['chat']->public_id,
            'message_public_id' => $fixture['message']->public_id,
            'conversation_title' => 'Database choice',
            'conversation_kind' => ConversationKind::Chat->value,
        ]);
    });

    it('refuses a container the person cannot add tasks to', function (): void {
        $fixture = messageTaskFixture();
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);

        expect(fn () => taskFromMessage($fixture['member'], $fixture['message'], $hidden['container']))
            ->toThrow(ValidationException::class);

        expect(Task::query()->where('source_message_id', $fixture['message']->id)->exists())->toBeFalse();
    });

    it('tells the people in the conversation to refresh its tasks', function (): void {
        $fixture = messageTaskFixture();
        Event::fake([UserWorkspaceChanged::class]);

        taskFromMessage($fixture['member'], $fixture['message'], $fixture['container']);

        Event::assertDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->subject === BroadcastConversationChange::TASKS
            && $event->publicId === $fixture['chat']->public_id
            && $event->userId === $fixture['member']->id);
    });

    it('lets only the people in the conversation make a task from any of its messages', function (): void {
        $fixture = messageTaskFixture();
        $agentMessage = ConversationMessage::factory()->from($fixture['agentUser'], $fixture['chat'])->create()->load('conversation');
        $outsider = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        expect(Gate::forUser($fixture['member'])->allows('createTask', $agentMessage))->toBeTrue();
        expect(Gate::forUser($outsider)->allows('createTask', $agentMessage))->toBeFalse();
        expect(Gate::forUser($fixture['agentUser'])->allows('createTask', $agentMessage))->toBeFalse();
    });
});

describe('the link from a task to its message', function (): void {
    it('shows only to the people in the conversation, never to others who can see the task', function (): void {
        $fixture = messageTaskFixture();
        $result = taskFromMessage($fixture['member'], $fixture['message'], $fixture['container']);
        $task = Task::query()->where('public_id', $result->public_id)->sole();
        $stackAdmin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
        $platformAdmin = User::factory()->admin()->create(['stack_id' => $fixture['stack']->id]);

        expect(app(GetTask::class)->handle($task, $fixture['member'])->source_message?->message_public_id)->toBe($fixture['message']->public_id);
        expect(app(GetTask::class)->handle($task, $stackAdmin)->source_message)->toBeNull();
        expect(app(GetTask::class)->handle($task, $platformAdmin)->source_message)->toBeNull();
    });

    it('is left out of task lists', function (): void {
        $fixture = messageTaskFixture();
        $result = taskFromMessage($fixture['member'], $fixture['message'], $fixture['container']);

        $listed = collect(app(ListTasks::class)->handle($fixture['member'], $fixture['container']->public_id)->items())->firstWhere('public_id', $result->public_id);

        expect($listed->source_message)->toBeNull();
    });

    it('goes away when the message is deleted, and the task stays', function (): void {
        $fixture = messageTaskFixture();
        $result = taskFromMessage($fixture['member'], $fixture['message'], $fixture['container']);

        app(DeleteConversationMessage::class)->handle($fixture['member'], $fixture['message']->load('conversation'));

        $task = Task::query()->where('public_id', $result->public_id)->sole();
        expect($task->source_message_id)->toBeNull();
        expect(app(GetTask::class)->handle($task, $fixture['member'])->source_message)->toBeNull();
    });
});
