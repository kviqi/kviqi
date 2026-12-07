<?php

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Data\UpdateChatTasksData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\UpdateChatTasks;
use App\Actions\Task\Data\TaskSummaryData;
use App\Enums\AgentRunStatus;
use App\Events\UserWorkspaceChanged;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

/**
 * The member's chat with her agent in the fixture's container, about the given tasks.
 *
 * @param  array<string, mixed>  $fixture
 * @param  list<Task>  $tasks
 */
function containerChatAbout(array $fixture, array $tasks = []): Conversation
{
    $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
    $chat->attachedTasks()->attach(array_map(fn (Task $task): int => $task->id, $tasks));

    return $chat;
}

/**
 * @param  array{add?: list<string>, remove?: list<string>}  $change
 * @return Collection<int, TaskSummaryData>
 */
function updateChatTasksAs(User $person, Conversation $chat, array $change): Collection
{
    return app(UpdateChatTasks::class)->handle($person, $chat, UpdateChatTasksData::validateAndCreate($change));
}

/**
 * @return list<string>
 */
function chatTaskPublicIds(Conversation $chat): array
{
    return $chat->attachedTasks()->pluck('tasks.public_id')->all();
}

describe('UpdateChatTasks action', function (): void {
    it('takes away and adds tasks, and returns the chat\'s tasks as they are now', function (): void {
        $fixture = containerChatFixture();
        $kept = containerChatTask($fixture, ['title' => 'Write the launch post']);
        $added = containerChatTask($fixture);
        $chat = containerChatAbout($fixture, [$fixture['task'], $kept]);

        $result = updateChatTasksAs($fixture['member'], $chat, ['add' => [$added->public_id], 'remove' => [$fixture['task']->public_id]]);

        expect(chatTaskPublicIds($chat))->toEqualCanonicalizing([$kept->public_id, $added->public_id]);
        expect($result->pluck('public_id')->all())->toEqualCanonicalizing([$kept->public_id, $added->public_id]);
        expect($result->firstWhere('public_id', $kept->public_id)->title)->toBe('Write the launch post');
    });

    it('changes nothing when adding a task already there or taking away one that is not', function (): void {
        $fixture = containerChatFixture();
        $other = containerChatTask($fixture);
        $chat = containerChatAbout($fixture, [$fixture['task']]);

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$fixture['task']->public_id]]);
        $result = updateChatTasksAs($fixture['member'], $chat, ['add' => [$fixture['task']->public_id], 'remove' => [$other->public_id]]);

        expect(chatTaskPublicIds($chat))->toBe([$fixture['task']->public_id]);
        expect($chat->attachedTasks()->count())->toBe(1);
        expect($result->pluck('public_id')->all())->toBe([$fixture['task']->public_id]);
    });

    it('adds a task from another container the person can see', function (): void {
        $fixture = containerChatFixture();
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $elsewhere['container']->users()->attach($fixture['member']);
        $farTask = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create();
        $chat = containerChatAbout($fixture);

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$farTask->public_id]]);

        expect(chatTaskPublicIds($chat))->toBe([$farTask->public_id]);
    });

    it('takes away a task that was deleted since', function (): void {
        $fixture = containerChatFixture();
        $chat = containerChatAbout($fixture, [$fixture['task']]);
        $fixture['task']->delete();

        updateChatTasksAs($fixture['member'], $chat, ['remove' => [$fixture['task']->public_id]]);

        expect($chat->attachedTasks()->withTrashed()->exists())->toBeFalse();
    });

    it('gives the agent\'s next run in the chat the tasks as they are now', function (): void {
        $fixture = containerChatFixture();
        $added = containerChatTask($fixture);
        $chat = containerChatAbout($fixture, [$fixture['task']]);

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$added->public_id], 'remove' => [$fixture['task']->public_id]]);
        app(ReplyToConversation::class)->handle($fixture['member'], $chat, ReplyToConversationData::from(['body' => 'And now?']));

        $run = agentRuns($fixture)->sole();
        expect($run->status)->toBe(AgentRunStatus::Queued);
        expect($run->prompt)->toContain(QueueAgentRun::ATTACHED_TASKS_NOTE);
        expect(collect($run->context_snapshot['attached_tasks'])->pluck('public_id')->all())->toBe([$added->public_id]);
    });

    it('tells only the person who made the change to reload the chat\'s tasks', function (): void {
        $fixture = containerChatFixture();
        $chat = containerChatAbout($fixture);
        Event::fake([UserWorkspaceChanged::class]);

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$fixture['task']->public_id]]);

        Event::assertDispatchedTimes(UserWorkspaceChanged::class, 1);
        Event::assertDispatched(UserWorkspaceChanged::class, fn (UserWorkspaceChanged $event): bool => $event->subject === BroadcastConversationChange::ATTACHED_TASKS
            && $event->userId === $fixture['member']->id
            && $event->publicId === $chat->public_id);
    });

    it('refuses a task the person cannot see, and changes nothing', function (Closure $add): void {
        $fixture = containerChatFixture();
        $other = containerChatTask($fixture);
        $chat = containerChatAbout($fixture, [$fixture['task']]);

        expectValidationError(fn () => updateChatTasksAs($fixture['member'], $chat, [
            'add' => [$other->public_id, $add($fixture)],
            'remove' => [$fixture['task']->public_id],
        ]), 'add');

        expect(chatTaskPublicIds($chat))->toBe([$fixture['task']->public_id]);
    })->with([
        'a task in a container they are not in' => [fn (array $fixture): string => $fixture['hiddenTask']->public_id],
        'a task that does not exist' => [fn (array $fixture): string => 'tsk_missing'],
    ]);

    it('keeps a platform admin to the tasks of their own stack', function (): void {
        $fixture = containerChatFixture();
        $admin = User::factory()->admin()->create();
        $chat = Conversation::factory()->chat($admin)->create();

        expectValidationError(fn () => updateChatTasksAs($admin, $chat, ['add' => [$fixture['task']->public_id]]), 'add');

        expect($chat->attachedTasks()->exists())->toBeFalse();
    });

    it('refuses to go over the most tasks a chat can be about, and changes nothing', function (): void {
        $fixture = containerChatFixture();
        $attached = Task::factory()->count(StartTasksChatData::MAX_TASKS)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $chat = containerChatAbout($fixture, $attached->all());
        $removed = $attached->first();

        expectValidationError(fn () => updateChatTasksAs($fixture['member'], $chat, [
            'add' => [$fixture['task']->public_id, containerChatTask($fixture)->public_id],
            'remove' => [$removed->public_id],
        ]), 'add');

        expect($chat->attachedTasks()->count())->toBe(StartTasksChatData::MAX_TASKS);
        expect(chatTaskPublicIds($chat))->toContain($removed->public_id)->not->toContain($fixture['task']->public_id);
    });

    it('fills a chat up to the most tasks it can be about when one makes room', function (): void {
        $fixture = containerChatFixture();
        $attached = Task::factory()->count(StartTasksChatData::MAX_TASKS)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $chat = containerChatAbout($fixture, $attached->all());

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$fixture['task']->public_id], 'remove' => [$attached->first()->public_id]]);

        expect($chat->attachedTasks()->count())->toBe(StartTasksChatData::MAX_TASKS);
        expect(chatTaskPublicIds($chat))->toContain($fixture['task']->public_id)->not->toContain($attached->first()->public_id);
    });

    it('leaves tasks the person can no longer see out of the most a chat can be about', function (): void {
        $fixture = containerChatFixture();
        $visible = Task::factory()->count(StartTasksChatData::MAX_TASKS - 1)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $chat = containerChatAbout($fixture, [...$visible->all(), $fixture['hiddenTask']]);

        updateChatTasksAs($fixture['member'], $chat, ['add' => [$fixture['task']->public_id]]);

        expect($chat->attachedTasks()->count())->toBe(StartTasksChatData::MAX_TASKS + 1);
        expect(chatTaskPublicIds($chat))->toContain($fixture['task']->public_id);
    });
});

describe('UpdateChatTasksData', function (): void {
    it('rejects no change, too many tasks, and repeats', function (array $input, string $error): void {
        expectValidationError(fn () => UpdateChatTasksData::validate($input), $error);
    })->with([
        'nothing at all' => [[], 'add'],
        'empty add and remove' => [['add' => [], 'remove' => []], 'add'],
        'more than 50 to add' => [['add' => array_map(fn (int $number): string => "tsk_{$number}", range(1, StartTasksChatData::MAX_TASKS + 1))], 'add'],
        'more than 50 to take away' => [['remove' => array_map(fn (int $number): string => "tsk_{$number}", range(1, StartTasksChatData::MAX_TASKS + 1))], 'remove'],
        'a task twice' => [['add' => ['tsk_1', 'tsk_1']], 'add.0'],
    ]);

    it('accepts only adding, or only taking away', function (array $input): void {
        expect(UpdateChatTasksData::validateAndCreate($input))->toBeInstanceOf(UpdateChatTasksData::class);
    })->with([
        'only add' => [['add' => ['tsk_1']]],
        'only remove' => [['remove' => ['tsk_1']]],
    ]);
});

describe('changing the tasks of a chat', function (): void {
    it('is only for the person who started it', function (): void {
        $fixture = containerChatFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user, $colleague)->create(['container_id' => $fixture['container']->id]);
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(Gate::forUser($fixture['member'])->allows('updateTasks', $chat))->toBeTrue();
        expect(Gate::forUser($colleague)->allows('updateTasks', $chat))->toBeFalse();
        expect(Gate::forUser($fixture['agent']->user)->allows('updateTasks', $chat))->toBeFalse();
        expect(Gate::forUser($outsider)->allows('updateTasks', $chat))->toBeFalse();
    });

    it('is not for a direct conversation or a channel', function (): void {
        $fixture = agentConversationFixture();
        $channel = Conversation::factory()->channel($fixture['user'])->create();

        expect(Gate::forUser($fixture['user'])->allows('updateTasks', $fixture['conversation']))->toBeFalse();
        expect(Gate::forUser($fixture['user'])->allows('updateTasks', $channel))->toBeFalse();
    });
});
