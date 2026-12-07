<?php

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\StartChat;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerType;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;

/**
 * @param  array<string, mixed>  $input
 */
function startChatWith(User $person, AiAgent $agent, array $input = []): Conversation
{
    return app(StartChat::class)->handle($person, StartChatData::from([
        'agent_public_id' => $agent->public_id,
        ...$input,
    ]));
}

describe('StartChat action', function (): void {
    it('starts a chat between the person and their agent without starting the agent', function (): void {
        ['user' => $person, 'agent' => $agent] = $fixture = agentTaskFixture();

        $chat = startChatWith($person, $agent);

        $stored = $chat->fresh();
        expect($stored->kind)->toBe(ConversationKind::Chat);
        expect($stored->title)->toBe('Chat with Frank');
        expect($stored->created_by)->toBe($person->id);
        expect($stored->pair_key)->toBeNull();
        expect($stored->participants()->pluck('user_id')->all())->toEqualCanonicalizing([$person->id, $agent->user_id]);
        expect($stored->messages()->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    });

    it('titles the chat from the given title, else the first message, else the agent', function (array $input, string $title): void {
        ['user' => $person, 'agent' => $agent] = agentTaskFixture();

        $chat = startChatWith($person, $agent, $input);

        expect($chat->fresh()->title)->toBe($title);
    })->with([
        'a given title, trimmed' => [['title' => '  Database choice  ', 'body' => 'Postgres or MySQL?'], 'Database choice'],
        'a blank title falls back to the message' => [['title' => '   ', 'body' => 'Postgres or MySQL?'], 'Postgres or MySQL?'],
        'a long first message, squished and cut' => [
            ['body' => "  Can you   compare\nPostgres and MySQL for our analytics workload over the next quarter please?"],
            'Can you compare Postgres and MySQL for our analytics workloa...',
        ],
        'no title or message' => [[], 'Chat with Frank'],
    ]);

    it('posts a first message and starts the agent on it as a chat', function (): void {
        ['user' => $person, 'agent' => $agent] = $fixture = agentTaskFixture();

        $chat = startChatWith($person, $agent, ['body' => 'Postgres or MySQL?']);

        $run = agentRuns($fixture)->sole();
        expect($run->conversation_id)->toBe($chat->id);
        expect($run->requested_by)->toBe($person->id);
        expect($run->status)->toBe(AgentRunStatus::Queued);
        expect($run->prompt)->toBe(ReplyToConversation::CHAT_PROMPT);
        expect($run->task_id)->toBeNull();
        expect($run->context_snapshot['thread'])->toBe([['author' => $person->name, 'body' => 'Postgres or MySQL?']]);
        expect($chat->messages()->sole()->body)->toBe('Postgres or MySQL?');
    });

    it('refuses an agent the person cannot use, without starting a chat', function (Closure $unusableAgent): void {
        $fixture = agentTaskFixture();
        $agent = $unusableAgent($fixture);

        expectValidationError(fn () => startChatWith($fixture['user'], $agent, ['body' => 'Hello']), 'agent_public_id');

        expect(Conversation::query()->where('kind', ConversationKind::Chat->value)->where('created_by', $fixture['user']->id)->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    })->with([
        'a colleague\'s agent' => [fn (array $fixture): AiAgent => AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create()],
        'an inactive agent' => [function (array $fixture): AiAgent {
            $fixture['agent']->update(['active' => false]);

            return $fixture['agent'];
        }],
    ]);

    it('keeps two chats with the same agent apart', function (): void {
        ['user' => $person, 'agent' => $agent] = $fixture = agentTaskFixture();
        $first = startChatWith($person, $agent, ['body' => 'Plan the launch.']);
        $second = startChatWith($person, $agent, ['body' => 'Pick a database.']);

        app(ReplyToConversation::class)->handle($person, $second, ReplyToConversationData::from(['body' => 'Postgres, probably.']));

        expect($first->id)->not->toBe($second->id);
        $threadOf = fn (Conversation $chat): array => collect(agentRuns($fixture)->where('conversation_id', $chat->id)->sole()->context_snapshot['thread'])->pluck('body')->all();
        expect($threadOf($first))->toBe(['Plan the launch.']);
        expect($threadOf($second))->toBe(['Pick a database.', 'Postgres, probably.']);
    });
});

describe('StartChat in a container', function (): void {
    it('starts a chat in a project, sprint or list about the tasks given, and the agent sees them and may reach the container', function (ContainerType $type): void {
        $fixture = containerChatFixture($type);
        $second = containerChatTask($fixture);

        $chat = startChatWith($fixture['member'], $fixture['agent'], [
            'container_public_id' => $fixture['container']->public_id,
            'task_public_ids' => [$second->public_id, $fixture['task']->public_id],
            'body' => 'What should we do first?',
        ]);

        $stored = $chat->fresh();
        expect($stored->kind)->toBe(ConversationKind::Chat);
        expect($stored->container_id)->toBe($fixture['container']->id);
        expect($stored->created_by)->toBe($fixture['member']->id);
        expect($stored->attachedTasks()->pluck('tasks.public_id')->all())->toEqualCanonicalizing([$second->public_id, $fixture['task']->public_id]);

        $run = agentRuns($fixture)->sole();
        expect($run->conversation_id)->toBe($chat->id);
        expect($run->prompt)->toContain(QueueAgentRun::ATTACHED_TASKS_NOTE);
        expect(collect($run->context_snapshot['attached_tasks'])->pluck('public_id')->all())->toEqualCanonicalizing([$second->public_id, $fixture['task']->public_id]);
        expect($run->ownContainerIds())->toContain($fixture['container']->id);
    })->with([
        'a project' => [ContainerType::Project],
        'a sprint' => [ContainerType::Sprint],
        'a list' => [ContainerType::List],
    ]);

    it('names the container to the agent with no tasks: a project as its project, a sprint or list as its container', function (ContainerType $type, string $key): void {
        $fixture = containerChatFixture($type);

        startChatWith($fixture['member'], $fixture['agent'], [
            'container_public_id' => $fixture['container']->public_id,
            'body' => 'What is late?',
        ]);

        $run = agentRuns($fixture)->sole();
        $container = $fixture['container'];
        expect($run->context_snapshot)->toHaveKey($key)->not->toHaveKey('attached_tasks');
        expect($run->context_snapshot[$key])->toBe($key === 'project'
            ? ['id' => $container->public_id, 'name' => 'Website']
            : ['id' => $container->public_id, 'name' => 'Website', 'type' => $type->value]);
        expect($run->context_snapshot)->not->toHaveKey($key === 'project' ? 'container' : 'project');
        expect($run->prompt)->toStartWith(ReplyToConversation::CHAT_PROMPT)
            ->toContain("This chat is about the {$type->value} \"Website\" (id {$container->public_id}).")
            ->not->toContain(QueueAgentRun::ATTACHED_TASKS_NOTE);
    })->with([
        'a project' => [ContainerType::Project, 'project'],
        'a sprint' => [ContainerType::Sprint, 'container'],
        'a list' => [ContainerType::List, 'container'],
    ]);

    it('names no container to the agent in a chat without one', function (): void {
        $fixture = containerChatFixture();

        startChatWith($fixture['member'], $fixture['agent'], ['body' => 'What is late?']);

        $run = agentRuns($fixture)->sole();
        expect($run->context_snapshot)->not->toHaveKey('project')->not->toHaveKey('container');
        expect($run->prompt)->not->toContain('This chat is about the');
    });

    it('attaches a task once when the caller and the input both give it', function (): void {
        $fixture = containerChatFixture();

        $chat = app(StartChat::class)->handle($fixture['member'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'task_public_ids' => [$fixture['task']->public_id],
        ]), $fixture['container'], [$fixture['task']->id]);

        expect($chat->attachedTasks()->pluck('tasks.public_id')->all())->toBe([$fixture['task']->public_id]);
        expect($chat->container_id)->toBe($fixture['container']->id);
    });

    it('refuses what the person cannot see, without starting a chat', function (Closure $input, string $error): void {
        $fixture = containerChatFixture();

        expectValidationError(fn () => startChatWith($fixture['member'], $fixture['agent'], ['body' => 'Hello', ...$input($fixture)]), $error);

        expect(Conversation::query()->where('kind', ConversationKind::Chat->value)->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
        expect(agentRuns($fixture)->exists())->toBeFalse();
    })->with([
        'a task in a container they are not in' => [
            fn (array $fixture): array => ['task_public_ids' => [$fixture['task']->public_id, $fixture['hiddenTask']->public_id]],
            'task_public_ids',
        ],
        'a task that does not exist' => [
            fn (array $fixture): array => ['task_public_ids' => ['tsk_missing']],
            'task_public_ids',
        ],
        'a container they are not in' => [
            fn (array $fixture): array => ['container_public_id' => $fixture['hiddenTask']->container()->value('public_id')],
            'container_public_id',
        ],
        'a container that does not exist' => [
            fn (array $fixture): array => ['container_public_id' => 'con_missing'],
            'container_public_id',
        ],
    ]);

    it('refuses more tasks than a chat can be about once the caller\'s are added, without starting a chat', function (): void {
        $fixture = containerChatFixture();
        $given = Task::factory()->count(StartTasksChatData::MAX_TASKS)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(fn () => app(StartChat::class)->handle($fixture['member'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'task_public_ids' => [$fixture['task']->public_id],
        ]), $fixture['container'], $given->modelKeys()), 'task_public_ids');

        expect(Conversation::query()->where('kind', ConversationKind::Chat->value)->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
    });
});

describe('StartChatData', function (): void {
    it('rejects too many tasks, and repeats', function (array $input, string $error): void {
        expectValidationError(fn () => StartChatData::validate(['agent_public_id' => 'agt_1', ...$input]), $error);
    })->with([
        'more than 50 tasks' => [['task_public_ids' => array_map(fn (int $number): string => "tsk_{$number}", range(1, StartTasksChatData::MAX_TASKS + 1))], 'task_public_ids'],
        'a task twice' => [['task_public_ids' => ['tsk_1', 'tsk_1']], 'task_public_ids.0'],
    ]);
});
