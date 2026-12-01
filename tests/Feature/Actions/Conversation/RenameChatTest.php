<?php

use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\RenameChat;
use App\Models\Conversation;

describe('RenameChat action', function (): void {
    it('renames the chat without moving it in the inbox', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agent']->user)->create(['title' => 'Old title']);
        $updatedAt = $chat->fresh()->updated_at;
        $this->travel(1)->hour();

        $renamed = app(RenameChat::class)->handle($fixture['user'], $chat, RenameChatData::from(['title' => '  Database choice  ']));

        expect($renamed->title)->toBe('Database choice');
        expect($chat->fresh()->title)->toBe('Database choice');
        expect($chat->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
    });

    it('refuses to rename a direct conversation', function (): void {
        $fixture = agentConversationFixture();

        expectValidationError(
            fn () => app(RenameChat::class)->handle($fixture['user'], $fixture['conversation'], RenameChatData::from(['title' => 'Database choice'])),
            'title',
        );

        expect($fixture['conversation']->fresh()->title)->toBeNull();
    });

    it('rejects a blank or too long title', function (string $title): void {
        expectValidationError(fn () => RenameChatData::validateAndCreate(['title' => $title]), 'title');
    })->with([
        'blank' => [''],
        'too long' => [str_repeat('a', RenameChatData::MAX_TITLE_LENGTH + 1)],
    ]);
});
