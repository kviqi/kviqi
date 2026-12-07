<?php

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\StartTasksChat;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationKind;
use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

/**
 * A member's agent Frank, and a project "Website" the member is invited to, with a task "Pick a
 * database" in it. The stack also has a project the member is not in, with a task.
 *
 * @return array<string, mixed>
 */
function tasksChatFixture(): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Mia']);
        $fixture['container']->users()->attach($member);

        return $member;
    });
    $fixture['member'] = $fixture['owner'];
    $fixture['container']->update(['type' => ContainerType::Project, 'name' => 'Website']);

    $hidden = secondaryTaskContainerFixture($fixture['stack']);
    $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
    $fixture['hiddenTask'] = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create();

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $attributes
 */
function tasksChatTask(array $fixture, array $attributes = []): Task
{
    return Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create($attributes);
}

/**
 * @param  array<string, mixed>  $input
 */
function startTasksChat(User $person, AiAgent $agent, array $input): ConversationData
{
    return app(StartTasksChat::class)->handle($person, StartTasksChatData::validateAndCreate([
        'agent_public_id' => $agent->public_id,
        'body' => 'What should we do first?',
        ...$input,
    ]));
}

function tasksChat(ConversationData $data): Conversation
{
    return Conversation::query()->withoutGlobalScope('stack')->where('public_id', $data->public_id)->sole();
}

/**
 * @return list<string>
 */
function attachedTaskPublicIds(Conversation $chat): array
{
    return $chat->attachedTasks()->pluck('tasks.public_id')->all();
}

describe('StartTasksChat action', function (): void {
    it('starts a chat about the picked tasks, posts the question and starts the agent with them', function (): void {
        $fixture = tasksChatFixture();
        $second = tasksChatTask($fixture, ['title' => 'Write the launch post', 'type' => TaskType::Task, 'priority' => TaskPriority::High, 'due_date' => '2026-12-24']);
        $second->assignees()->attach($fixture['member']);

        $result = startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$second->public_id, $fixture['task']->public_id]]);

        $chat = tasksChat($result);
        expect($result->kind)->toBe(ConversationKind::Chat);
        expect($result->title)->toBe('2 tasks in Website');
        expect($chat->container_id)->toBe($fixture['container']->id);
        expect($chat->created_by)->toBe($fixture['member']->id);
        expect($chat->participants()->pluck('user_id')->all())->toEqualCanonicalizing([$fixture['member']->id, $fixture['agent']->user_id]);
        expect(attachedTaskPublicIds($chat))->toEqualCanonicalizing([$second->public_id, $fixture['task']->public_id]);
        expect($chat->messages()->sole()->body)->toBe('What should we do first?');

        $run = agentRuns($fixture)->sole();
        expect($run->conversation_id)->toBe($chat->id);
        expect($run->prompt)->toStartWith(ReplyToConversation::CHAT_PROMPT)->toContain(QueueAgentRun::ATTACHED_TASKS_NOTE);
        expect(collect($run->context_snapshot['attached_tasks'])->keyBy('public_id')->all())->toEqual([
            $second->public_id => [
                'public_id' => $second->public_id,
                'title' => 'Write the launch post',
                'type' => 'task',
                'status' => $fixture['open']->name,
                'priority' => 'high',
                'due_date' => '2026-12-24',
                'project' => 'Website',
                'assignees' => ['Mia'],
            ],
            $fixture['task']->public_id => [
                'public_id' => $fixture['task']->public_id,
                'title' => 'Pick a database',
                'type' => $fixture['task']->type->value,
                'status' => $fixture['open']->name,
                'priority' => $fixture['task']->priority?->value,
                'due_date' => $fixture['task']->due_date?->toDateString(),
                'project' => 'Website',
                'assignees' => [],
            ],
        ]);
    });

    it('gives a later reply\'s run the tasks too, leaving out a deleted one', function (): void {
        $fixture = tasksChatFixture();
        $second = tasksChatTask($fixture);
        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$fixture['task']->public_id, $second->public_id]]));
        agentRuns($fixture)->update(['status' => AgentRunStatus::Succeeded]);
        $second->delete();

        app(ReplyToConversation::class)->handle($fixture['member'], $chat, ReplyToConversationData::from(['body' => 'And now?']));

        $latest = agentRuns($fixture)->latest('id')->first();
        expect(collect($latest->context_snapshot['attached_tasks'])->pluck('public_id')->all())->toBe([$fixture['task']->public_id]);
        expect($latest->prompt)->toContain(QueueAgentRun::ATTACHED_TASKS_NOTE);
    });

    it('leaves a task out of a later run\'s prompt once the person can no longer see it', function (): void {
        $fixture = tasksChatFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $other['container']->update(['visibility' => ContainerVisibility::Invited]);
        $other['container']->users()->attach($fixture['member']);
        $farTask = Task::factory()->for($other['container'])->for($other['open'], 'status')->create(['title' => 'Book the secret venue']);
        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$fixture['task']->public_id, $farTask->public_id]]));
        agentRuns($fixture)->update(['status' => AgentRunStatus::Succeeded]);
        $other['container']->users()->detach($fixture['member']);

        app(ReplyToConversation::class)->handle($fixture['member'], $chat, ReplyToConversationData::from(['body' => 'And now?']));

        $latest = agentRuns($fixture)->latest('id')->first();
        expect(collect($latest->context_snapshot['attached_tasks'])->pluck('public_id')->all())->toBe([$fixture['task']->public_id]);
        expect($latest->prompt)->not->toContain('Book the secret venue');
    });

    it('names a task seen only through a placement by that placement, never its hidden main project', function (): void {
        $fixture = tasksChatFixture();
        $hiddenProject = $fixture['hiddenTask']->container()->sole();
        $hiddenProject->update(['type' => ContainerType::Project, 'name' => 'Secret launch']);
        TaskContainerPlacement::factory()->for($fixture['hiddenTask'])->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$fixture['hiddenTask']->public_id]]);

        $chat = tasksChat($result);
        $run = agentRuns($fixture)->sole();
        expect($result->title)->toBe('1 task in Website');
        expect($chat->container_id)->toBe($fixture['container']->id);
        expect($run->context_snapshot['attached_tasks'][0]['project'])->toBe('Website');
        expect($run->prompt)->not->toContain('Secret launch');
    });

    it('does not title or file the chat under a container the person cannot see', function (): void {
        $fixture = tasksChatFixture();
        $hiddenProject = $fixture['hiddenTask']->container()->sole();
        $hiddenProject->update(['type' => ContainerType::Project, 'name' => 'Secret launch']);
        $list = secondaryTaskContainerFixture($fixture['stack']);
        $list['container']->update(['visibility' => ContainerVisibility::Stack, 'type' => ContainerType::List, 'name' => 'Inbox']);
        TaskContainerPlacement::factory()->for($fixture['hiddenTask'])->for($list['container'])->for($list['open'], 'status')->create();

        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$fixture['hiddenTask']->public_id]]));

        expect($chat->title)->toBe('1 task');
        expect($chat->container_id)->toBeNull();
        expect(agentRuns($fixture)->sole()->context_snapshot['attached_tasks'][0]['project'])->toBe('Inbox');
    });

    it('adds a container\'s open top-level tasks after the picked ones, in list order, without repeats', function (): void {
        $fixture = tasksChatFixture();
        $fixture['task']->update(['sort_order' => 5]);
        $first = tasksChatTask($fixture, ['sort_order' => 1]);
        tasksChatTask($fixture, ['sort_order' => 2, 'status_id' => $fixture['done']->id]);
        tasksChatTask($fixture, ['sort_order' => 3, 'parent_task_id' => $first->id]);
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $elsewhere['container']->update(['visibility' => ContainerVisibility::Stack]);
        $placed = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create(['sort_order' => 4]);
        TaskContainerPlacement::factory()->for($placed)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $doneHere = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create(['sort_order' => 0]);
        TaskContainerPlacement::factory()->for($doneHere)->for($fixture['container'])->for($fixture['done'], 'status')->create();

        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], [
            'task_public_ids' => [$fixture['task']->public_id],
            'container_public_ids' => [$fixture['container']->public_id],
        ]));

        expect(attachedTaskPublicIds($chat))->toEqualCanonicalizing([$fixture['task']->public_id, $first->public_id, $placed->public_id]);
        expect($chat->title)->toBe('3 tasks in Website');
        expect($chat->container_id)->toBe($fixture['container']->id);
    });

    it('stops at the most tasks a chat can be about', function (): void {
        $fixture = tasksChatFixture();
        Task::factory()->count(StartTasksChatData::MAX_TASKS)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], ['container_public_ids' => [$fixture['container']->public_id]]));

        expect($chat->attachedTasks()->count())->toBe(StartTasksChatData::MAX_TASKS);
        expect($chat->title)->toBe(StartTasksChatData::MAX_TASKS.' tasks in Website');
    });

    it('titles the chat by the tasks and where they are, and belongs to a project only when they all share it', function (Closure $tasks, Closure $expected): void {
        $fixture = tasksChatFixture();

        $chat = tasksChat(startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => array_map(fn (Task $task): string => $task->public_id, $tasks($fixture))]));

        [$title, $containerId] = $expected($fixture);
        expect($chat->title)->toBe($title);
        expect($chat->container_id)->toBe($containerId);
    })->with([
        'one task' => [
            fn (array $fixture): array => [$fixture['task']],
            fn (array $fixture): array => ['1 task in Website', $fixture['container']->id],
        ],
        'tasks in two places' => [
            function (array $fixture): array {
                $other = secondaryTaskContainerFixture($fixture['stack']);
                $other['container']->update(['visibility' => ContainerVisibility::Stack]);

                return [$fixture['task'], Task::factory()->for($other['container'])->for($other['open'], 'status')->create()];
            },
            fn (array $fixture): array => ['2 tasks', null],
        ],
        'tasks in one list' => [
            function (array $fixture): array {
                $fixture['container']->update(['type' => ContainerType::List, 'name' => 'Inbox']);

                return [$fixture['task'], tasksChatTask($fixture)];
            },
            fn (array $fixture): array => ['2 tasks in Inbox', null],
        ],
        'a task placed in the project from a list' => [
            function (array $fixture): array {
                $list = secondaryTaskContainerFixture($fixture['stack']);
                $list['container']->update(['visibility' => ContainerVisibility::Stack]);
                $placed = Task::factory()->for($list['container'])->for($list['open'], 'status')->create();
                TaskContainerPlacement::factory()->for($placed)->for($fixture['container'])->for($fixture['open'], 'status')->create();

                return [$placed, $fixture['task']];
            },
            fn (array $fixture): array => ['2 tasks in Website', $fixture['container']->id],
        ],
    ]);

    it('keeps a given title', function (): void {
        $fixture = tasksChatFixture();

        $result = startTasksChat($fixture['member'], $fixture['agent'], ['task_public_ids' => [$fixture['task']->public_id], 'title' => 'Launch plan']);

        expect($result->title)->toBe('Launch plan');
    });

    it('refuses what the person cannot see, without starting a chat', function (Closure $input, string $error): void {
        $fixture = tasksChatFixture();

        expectValidationError(fn () => startTasksChat($fixture['member'], $fixture['agent'], $input($fixture)), $error);

        expect(Conversation::query()->where('kind', ConversationKind::Chat->value)->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    })->with([
        'a task in a project they are not in' => [
            fn (array $fixture): array => ['task_public_ids' => [$fixture['task']->public_id, $fixture['hiddenTask']->public_id]],
            'task_public_ids',
        ],
        'a task that does not exist' => [
            fn (array $fixture): array => ['task_public_ids' => ['tsk_missing']],
            'task_public_ids',
        ],
        'a project they are not in' => [
            fn (array $fixture): array => ['container_public_ids' => [$fixture['hiddenTask']->container()->value('public_id')]],
            'container_public_ids',
        ],
        'no tasks at all' => [
            fn (array $fixture): array => [],
            'task_public_ids',
        ],
        'a container with no open tasks' => [
            function (array $fixture): array {
                $fixture['task']->update(['status_id' => $fixture['done']->id]);

                return ['container_public_ids' => [$fixture['container']->public_id]];
            },
            'task_public_ids',
        ],
        'no question' => [
            fn (array $fixture): array => ['task_public_ids' => [$fixture['task']->public_id], 'body' => '   '],
            'body',
        ],
    ]);

    it('keeps a platform admin to the tasks of their own stack', function (): void {
        $fixture = tasksChatFixture();
        $admin = User::factory()->admin()->create();
        $agent = AiAgent::factory()->ownedBy($admin)->create();

        expectValidationError(fn () => startTasksChat($admin, $agent, ['task_public_ids' => [$fixture['task']->public_id]]), 'task_public_ids');
        expectValidationError(fn () => startTasksChat($admin, $agent, ['container_public_ids' => [$fixture['container']->public_id]]), 'container_public_ids');

        expect(Conversation::query()->withoutGlobalScope('stack')->where('created_by', $admin->id)->exists())->toBeFalse();
    });

    it('refuses an agent the person cannot use, without starting a chat', function (): void {
        $fixture = tasksChatFixture();
        $colleaguesAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        expectValidationError(fn () => startTasksChat($fixture['member'], $colleaguesAgent, ['task_public_ids' => [$fixture['task']->public_id]]), 'agent_public_id');

        expect(Conversation::query()->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });
});

describe('StartTasksChatData', function (): void {
    it('rejects too many tasks or containers, and repeats', function (array $input, string $error): void {
        expectValidationError(fn () => StartTasksChatData::validate(['agent_public_id' => 'agt_1', 'body' => 'Hi', ...$input]), $error);
    })->with([
        'more than 50 tasks' => [['task_public_ids' => array_map(fn (int $number): string => "tsk_{$number}", range(1, StartTasksChatData::MAX_TASKS + 1))], 'task_public_ids'],
        'a task twice' => [['task_public_ids' => ['tsk_1', 'tsk_1']], 'task_public_ids.0'],
        'more than 5 containers' => [['container_public_ids' => array_map(fn (int $number): string => "con_{$number}", range(1, StartTasksChatData::MAX_CONTAINERS + 1))], 'container_public_ids'],
        'a container twice' => [['container_public_ids' => ['con_1', 'con_1']], 'container_public_ids.0'],
    ]);
});
