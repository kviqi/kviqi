<?php

use App\Actions\Conversation\ConnectChannelTool;
use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\Data\ConnectChannelToolData;
use App\Actions\Conversation\Data\ConnectedChannelToolData;
use App\Actions\Conversation\Data\PostChannelHookMessageData;
use App\Actions\Conversation\ListChannelTools;
use App\Actions\Conversation\PostChannelHookMessage;
use App\Actions\Conversation\RevokeChannelTool;
use App\Enums\ConversationKind;
use App\Enums\UserKind;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * `agentTaskFixture()` with a public channel the fixture's person created, which a colleague and
 * the person's agent Frank (its user named Frank, so it can be tagged) are in, and a stack admin
 * outside it.
 *
 * @return array<string, mixed>
 */
function toolChannelFixture(): array
{
    $fixture = agentTaskFixture();
    $fixture['agent']->user->update(['name' => $fixture['agent']->name]);
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['stackAdmin'] = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['channel'] = Conversation::factory()->channel($fixture['user'], $fixture['colleague'], $fixture['agent']->user)->create();

    return $fixture;
}

function connectTool(User $person, Conversation $channel, string $name = 'Deploy bot', ?string $emoji = '🚀'): ConnectedChannelToolData
{
    return app(ConnectChannelTool::class)->handle($person, $channel, ConnectChannelToolData::from([
        'name' => $name,
        'avatar_emoji' => $emoji,
    ]));
}

function postWithKey(string $key, string $text): bool
{
    $hook = app(PostChannelHookMessage::class);
    $tool = $hook->findTool($key);

    if ($tool === null) {
        return false;
    }

    $hook->handle($tool, PostChannelHookMessageData::from(['text' => $text]));

    return true;
}

describe('ConnectChannelTool action', function (): void {
    it('returns the key and its webhook URL once, and keeps only the key\'s hash and first characters', function (Closure $actor): void {
        $fixture = toolChannelFixture();

        $connected = connectTool($actor($fixture), $fixture['channel']);

        expect($connected->key)->toStartWith('kvq_')->toHaveLength(44);
        expect($connected->webhook_url)->toEndWith('/api/hooks/channel/'.$connected->key);
        expect($connected->hook_url)->toEndWith('/api/hooks/channel');
        expect($connected->tool->name)->toBe('Deploy bot');
        expect($connected->tool->avatar_emoji)->toBe('🚀');
        expect($connected->tool->token_prefix)->toBe(substr($connected->key, 0, 8));

        $stored = ConversationIntegration::query()->where('public_id', $connected->tool->public_id)->sole();
        expect($stored->conversation_id)->toBe($fixture['channel']->id);
        expect($stored->token_hash)->toBe(hash('sha256', $connected->key));
        expect(collect($stored->getAttributes())->contains($connected->key))->toBeFalse();
    })->with([
        'its creator' => [fn (array $fixture): User => $fixture['user']],
        'a stack admin' => [fn (array $fixture): User => $fixture['stackAdmin']],
    ]);

    it('posts as a user of its own in the stack, which is no person and not in the channel', function (): void {
        $fixture = toolChannelFixture();

        $connected = connectTool($fixture['user'], $fixture['channel']);

        $toolUser = ConversationIntegration::query()->where('public_id', $connected->tool->public_id)->sole()->user;
        expect($toolUser->kind)->toBe(UserKind::Integration);
        expect($toolUser->stack_id)->toBe($fixture['stack']->id);
        expect($toolUser->avatar_emoji)->toBe('🚀');
        expect($fixture['channel']->hasParticipant($toolUser))->toBeFalse();
    });

    it('refuses someone who is neither the channel\'s creator nor a stack admin', function (): void {
        $fixture = toolChannelFixture();

        expect(fn () => connectTool($fixture['colleague'], $fixture['channel']))->toThrow(AuthorizationException::class);

        expect($fixture['channel']->integrations()->exists())->toBeFalse();
    });

    it('refuses to connect a tool to a chat', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'])->create();

        expectValidationError(fn () => connectTool($fixture['user'], $chat), 'name');

        expect($chat->integrations()->exists())->toBeFalse();
    });
});

describe('ListChannelTools action', function (): void {
    it('lists the channel\'s own tools newest first, with who connected them', function (): void {
        $fixture = toolChannelFixture();
        $first = connectTool($fixture['user'], $fixture['channel'], 'First');
        $second = connectTool($fixture['stackAdmin'], $fixture['channel'], 'Second');
        $elsewhere = Conversation::factory()->channel($fixture['user'])->create();
        connectTool($fixture['user'], $elsewhere, 'Elsewhere');

        $tools = app(ListChannelTools::class)->handle($fixture['channel']);

        expect($tools->pluck('public_id')->all())->toBe([$second->tool->public_id, $first->tool->public_id]);
        expect($tools->pluck('created_by_name')->all())->toBe([$fixture['stackAdmin']->name, $fixture['user']->name]);
    });
});

describe('RevokeChannelTool action', function (): void {
    it('deletes the tool so its key stops working, and keeps its user and messages', function (): void {
        $fixture = toolChannelFixture();
        $connected = connectTool($fixture['user'], $fixture['channel']);
        postWithKey($connected->key, 'Deployed');
        $toolUserId = ConversationIntegration::query()->where('public_id', $connected->tool->public_id)->value('user_id');

        app(RevokeChannelTool::class)->handle($fixture['user'], $fixture['channel'], $connected->tool->public_id);

        expect(ConversationIntegration::query()->where('public_id', $connected->tool->public_id)->exists())->toBeFalse();
        expect(app(PostChannelHookMessage::class)->findTool($connected->key))->toBeNull();
        expect(User::query()->whereKey($toolUserId)->exists())->toBeTrue();
        expect(ConversationMessage::query()->where('conversation_id', $fixture['channel']->id)->where('user_id', $toolUserId)->pluck('body')->all())->toBe(['Deployed']);
    });

    it('refuses someone who is neither the channel\'s creator nor a stack admin', function (): void {
        $fixture = toolChannelFixture();
        $connected = connectTool($fixture['user'], $fixture['channel']);

        expect(fn () => app(RevokeChannelTool::class)->handle($fixture['colleague'], $fixture['channel'], $connected->tool->public_id))
            ->toThrow(AuthorizationException::class);

        expect(app(PostChannelHookMessage::class)->findTool($connected->key))->not->toBeNull();
    });

    it('finds no tool of another channel', function (): void {
        $fixture = toolChannelFixture();
        $elsewhere = Conversation::factory()->channel($fixture['user'])->create();
        $connected = connectTool($fixture['user'], $elsewhere);

        expect(fn () => app(RevokeChannelTool::class)->handle($fixture['user'], $fixture['channel'], $connected->tool->public_id))
            ->toThrow(ModelNotFoundException::class);

        expect(app(PostChannelHookMessage::class)->findTool($connected->key))->not->toBeNull();
    });
});

describe('PostChannelHookMessage action', function (): void {
    it('posts into the key\'s own channel only, as the tool, counted as unread, and starts no agent', function (): void {
        $fixture = toolChannelFixture();
        $connected = connectTool($fixture['user'], $fixture['channel']);
        $other = Conversation::factory()->channel($fixture['user'])->create();
        connectTool($fixture['user'], $other);

        expect(postWithKey($connected->key, '@'.$fixture['agent']->name.' the deploy failed'))->toBeTrue();

        $tool = ConversationIntegration::query()->where('public_id', $connected->tool->public_id)->sole();
        $message = ConversationMessage::query()->where('conversation_id', $fixture['channel']->id)->sole();
        expect($message->user_id)->toBe($tool->user_id);
        expect($message->body)->toBe('@Frank the deploy failed');
        expect(ConversationMessage::query()->where('conversation_id', $other->id)->exists())->toBeFalse();
        expect($tool->last_used_at)->not->toBeNull();
        expect(app(CountUnreadMessages::class)->handle($fixture['user']))->toBe(1);
        expect(app(CountUnreadMessages::class)->handle($fixture['colleague']))->toBe(1);
        expect(AiRun::query()->withoutGlobalScope('stack')->where('conversation_id', $fixture['channel']->id)->exists())->toBeFalse();
    });

    it('finds no tool for a key that is wrong, malformed or empty', function (string $key): void {
        $fixture = toolChannelFixture();
        connectTool($fixture['user'], $fixture['channel']);

        expect(app(PostChannelHookMessage::class)->findTool($key))->toBeNull();
    })->with([
        'a wrong key' => ['kvq_'.str_repeat('x', 40)],
        'no prefix' => [str_repeat('x', 44)],
        'empty' => [''],
    ]);

    it('finds no tool once its conversation is no longer a channel', function (): void {
        $fixture = toolChannelFixture();
        $connected = connectTool($fixture['user'], $fixture['channel']);
        $fixture['channel']->update(['kind' => ConversationKind::Chat, 'visibility' => null]);

        expect(app(PostChannelHookMessage::class)->findTool($connected->key))->toBeNull();
    });
});
