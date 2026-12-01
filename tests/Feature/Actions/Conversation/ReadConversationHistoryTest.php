<?php

use App\Actions\Conversation\ReadConversationHistory;
use App\Models\Conversation;
use App\Models\ConversationMessage;

describe('ReadConversationHistory action', function (): void {
    it('pages through the conversation newest first, saying whether older messages remain', function (): void {
        $fixture = agentConversationFixture();
        foreach (range(1, 5) as $number) {
            ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create(['body' => "Message {$number}"]);
        }
        $history = app(ReadConversationHistory::class);

        $newest = $history->handle($fixture['conversation'], limit: 2);
        $older = $history->handle($fixture['conversation'], $newest->messages[1]->public_id, 3);

        expect(collect($newest->messages)->pluck('body')->all())->toBe(['Message 5', 'Message 4']);
        expect($newest->messages[0]->author)->toBe($fixture['user']->name);
        expect($newest->has_more)->toBeTrue();
        expect(collect($older->messages)->pluck('body')->all())->toBe(['Message 3', 'Message 2', 'Message 1']);
        expect($older->has_more)->toBeFalse();
    });

    it('returns at most 50 messages a page', function (): void {
        $fixture = agentConversationFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->count(51)->create();

        $page = app(ReadConversationHistory::class)->handle($fixture['conversation'], limit: 100);

        expect($page->messages)->toHaveCount(ReadConversationHistory::MAX_LIMIT);
        expect($page->has_more)->toBeTrue();
    });

    it('refuses a before message from another conversation', function (): void {
        $fixture = agentConversationFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agentUser'])->create();
        $elsewhere = ConversationMessage::factory()->from($fixture['user'], $chat)->create();

        expectValidationError(fn () => app(ReadConversationHistory::class)->handle($fixture['conversation'], $elsewhere->public_id), 'before');
    });
});
