<?php

use App\Actions\Agent\Data\SetAgentAvatarData;
use App\Actions\Agent\SetAgentAvatar;
use App\Events\StackWorkspaceChanged;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

describe('SetAgentAvatar action', function (): void {
    it('gives the agent\'s user an emoji picture and tells the stack', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        Event::fake([StackWorkspaceChanged::class]);

        app(SetAgentAvatar::class)->handle($agent, SetAgentAvatarData::from(['avatar_emoji' => '🔭']));

        expect($agent->user->fresh()->avatar_emoji)->toBe('🔭');
        Event::assertDispatched(
            StackWorkspaceChanged::class,
            fn (StackWorkspaceChanged $event): bool => $event->subject === 'agent_identity' && $event->publicId === $agent->public_id,
        );
    });

    it('clears the picture with null', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        $agent->user->forceFill(['avatar_emoji' => '🦉'])->save();

        app(SetAgentAvatar::class)->handle($agent, SetAgentAvatarData::from(['avatar_emoji' => null]));

        expect($agent->user->fresh()->avatar_emoji)->toBeNull();
    });

    it('accepts one emoji, including ones built from several code points', function (string $emoji): void {
        expect(SetAgentAvatarData::validateAndCreate(['avatar_emoji' => $emoji])->avatar_emoji)->toBe($emoji);
    })->with([
        'plain' => ['🚀'],
        'with a variation selector' => ['🛠️'],
        'with a skin tone' => ['👍🏽'],
        'joined with a zero-width joiner' => ['🧑‍💻'],
        'three joined with two joiners' => ['👨‍👩‍👧'],
        'a flag' => ['🇩🇰'],
    ]);

    it('rejects anything but a single emoji', function (mixed $value): void {
        expect(fn () => SetAgentAvatarData::validate(['avatar_emoji' => $value]))
            ->toThrow(ValidationException::class);
    })->with([
        'a letter' => ['A'],
        'text' => ['robot'],
        'two emoji' => ['🔭🚀'],
        'a joined emoji and another' => ['🧑‍💻🚀'],
        'two emoji and a stray joiner' => ["🔭🚀\u{200D}"],
        'two flags' => ['🇩🇰🇸🇪'],
        'an emoji and text' => ['🔭 Scout'],
        'an emoji and a newline' => ["🔭\n"],
        'a number' => [7],
    ]);
});
