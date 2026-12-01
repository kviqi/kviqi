<?php

use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\StartChat;
use App\Enums\AgentRunStatus;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\Conversation;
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
