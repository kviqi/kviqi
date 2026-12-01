<?php

use App\Actions\Conversation\RevokeChannelTool;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * A channel with a person in it and a connected tool whose key is known.
 *
 * @return array{person: User, channel: Conversation, tool: ConversationIntegration, key: string}
 */
function channelHookFixture(): array
{
    $person = User::factory()->create();
    $channel = Conversation::factory()->channel($person)->create();
    $key = ConversationIntegration::KEY_PREFIX.Str::random(ConversationIntegration::KEY_RANDOM_LENGTH);
    $tool = ConversationIntegration::factory()->withKey($key)->create(['conversation_id' => $channel->id, 'created_by' => $person->id]);

    return compact('person', 'channel', 'tool', 'key');
}

/**
 * @param  array{channel: Conversation}  $fixture
 * @return list<string>
 */
function channelHookBodies(array $fixture): array
{
    return ConversationMessage::query()->where('conversation_id', $fixture['channel']->id)->pluck('body')->all();
}

describe('posting to a channel webhook', function (): void {
    it('posts the text as the tool with the key as a bearer token', function (): void {
        $fixture = channelHookFixture();

        $this->withToken($fixture['key'])
            ->postJson(route('api.hooks.channel'), ['text' => 'Deploy *finished*', 'username' => 'ignored'])
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $message = ConversationMessage::query()->where('conversation_id', $fixture['channel']->id)->sole();
        expect($message->user_id)->toBe($fixture['tool']->user_id);
        expect($message->body)->toBe('Deploy *finished*');
    });

    it('posts the text with the key in the URL', function (): void {
        $fixture = channelHookFixture();

        $this->postJson(route('api.hooks.channel.key', ['key' => $fixture['key']]), ['text' => 'Deploy finished'])
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        expect(channelHookBodies($fixture))->toBe(['Deploy finished']);
    });

    it('answers 401 and posts nothing without a key that is in use', function (Closure $key): void {
        $fixture = channelHookFixture();

        $this->withToken($key($fixture))
            ->postJson(route('api.hooks.channel'), ['text' => 'Deploy finished'])
            ->assertUnauthorized()
            ->assertJsonPath('ok', false);

        expect(channelHookBodies($fixture))->toBe([]);
    })->with([
        'a wrong key' => [fn (array $fixture): string => ConversationIntegration::KEY_PREFIX.Str::random(40)],
        'a revoked key' => [function (array $fixture): string {
            app(RevokeChannelTool::class)->handle($fixture['person'], $fixture['channel'], $fixture['tool']->public_id);

            return $fixture['key'];
        }],
        'no key' => [fn (array $fixture): string => ''],
    ]);

    it('answers 401 to a wrong key in the URL', function (): void {
        $fixture = channelHookFixture();

        $this->postJson(route('api.hooks.channel.key', ['key' => ConversationIntegration::KEY_PREFIX.Str::random(40)]), ['text' => 'Deploy finished'])
            ->assertUnauthorized();

        expect(channelHookBodies($fixture))->toBe([]);
    });

    it('checks the key before the body', function (): void {
        $this->withToken(ConversationIntegration::KEY_PREFIX.Str::random(40))
            ->postJson(route('api.hooks.channel'), [])
            ->assertUnauthorized();
    });

    it('refuses a missing or too long text with a valid key', function (array $body): void {
        $fixture = channelHookFixture();

        $this->withToken($fixture['key'])
            ->postJson(route('api.hooks.channel'), $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('text');

        expect(channelHookBodies($fixture))->toBe([]);
    })->with([
        'no text' => [[]],
        'over 10,000 characters' => [['text' => str_repeat('a', 10001)]],
    ]);

    it('does not open any other API route with the key', function (): void {
        $fixture = channelHookFixture();

        $this->withToken($fixture['key'])->getJson(route('api.conversations.index'))->assertUnauthorized();
    });

    it('limits each key to 60 posts a minute, without limiting other keys', function (): void {
        $fixture = channelHookFixture();
        $guessedKey = ConversationIntegration::KEY_PREFIX.Str::random(40);

        foreach (range(1, 60) as $attempt) {
            $this->withToken($guessedKey)->postJson(route('api.hooks.channel'), ['text' => 'Hi'])->assertUnauthorized();
        }

        $this->withToken($guessedKey)->postJson(route('api.hooks.channel'), ['text' => 'Hi'])->assertTooManyRequests();
        $this->postJson(route('api.hooks.channel.key', ['key' => $guessedKey]), ['text' => 'Hi'])->assertTooManyRequests();
        $this->withToken($fixture['key'])->postJson(route('api.hooks.channel'), ['text' => 'Hi'])->assertOk();
    });
});
