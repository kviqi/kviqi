<?php

use App\Actions\Conversation\ListQuickReactions;
use App\Models\ConversationMessageReaction;
use App\Models\User;

/**
 * The person reacts with this emoji on `$times` different messages.
 */
function reactWith(User $person, string $emoji, int $times = 1, ?DateTimeInterface $at = null): void
{
    ConversationMessageReaction::factory()->count($times)->create([
        'user_id' => $person->id,
        'emoji' => $emoji,
        'created_at' => $at ?? now(),
    ]);
}

describe('ListQuickReactions action', function (): void {
    it('shows the defaults to someone who has not reacted, whatever others use', function (): void {
        reactWith(User::factory()->create(), '🚀', 3);

        expect(app(ListQuickReactions::class)->handle(User::factory()->create()))
            ->toBe(['👍', '❤️', '😂', '🎉', '👀', '✅']);
    });

    it('puts the most used first, the latest used first among equals, and tops up from the defaults', function (): void {
        $person = User::factory()->create();
        reactWith($person, '🔥');
        reactWith($person, '🚀', 3);
        reactWith($person, '🌮');

        expect(app(ListQuickReactions::class)->handle($person))
            ->toBe(['🚀', '🌮', '🔥', '👍', '❤️', '😂']);
    });

    it('counts only the last 90 days', function (): void {
        $person = User::factory()->create();
        reactWith($person, '🚀', 3, now()->subDays(91));
        reactWith($person, '🌮', 1, now()->subDays(89));

        expect(app(ListQuickReactions::class)->handle($person))
            ->toBe(['🌮', '👍', '❤️', '😂', '🎉', '👀']);
    });

    it('does not repeat a default the person already uses', function (): void {
        $person = User::factory()->create();
        reactWith($person, '🎉', 2);
        reactWith($person, '👍');

        expect(app(ListQuickReactions::class)->handle($person))
            ->toBe(['🎉', '👍', '❤️', '😂', '👀', '✅']);
    });

    it('shows only six when the person uses more', function (): void {
        $person = User::factory()->create();
        foreach (['🚀', '🌮', '🔥', '🐛', '🧪', '📦', '🛠️', '🦊'] as $emoji) {
            reactWith($person, $emoji);
        }

        expect(app(ListQuickReactions::class)->handle($person))
            ->toBe(['🦊', '🛠️', '📦', '🧪', '🐛', '🔥']);
    });
});
