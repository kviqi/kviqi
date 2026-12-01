<?php

use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\ReplyToConversation;
use App\Enums\AgentKind;
use App\Models\Conversation;
use App\Models\ConversationMessage;

describe('queueing a coding agent run', function (): void {
    it('gives the run the task\'s repository and its own branch', function (): void {
        $fixture = codingAgentFixture();

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBe($fixture['repository']->id)
            ->and($run->context_snapshot['repository'])->toBe([
                'public_id' => $fixture['repository']->public_id,
                'name' => 'acme/web',
                'clone_url' => 'https://github.com/acme/web.git',
                'default_branch' => 'develop',
                'setup_commands' => ['composer install'],
                'test_commands' => ['php artisan test'],
            ])
            ->and($run->context_snapshot['branch'])->toBe('kviqi/'.$fixture['task']->public_id)
            ->and($run->context_snapshot['task']['public_id'])->toBe($fixture['task']->public_id);
    });

    it('keeps the repository as it was when the run was queued', function (): void {
        $fixture = codingAgentFixture();
        $run = startCodingRun($fixture);

        $fixture['repository']->update(['default_branch' => 'main', 'test_commands' => ['vendor/bin/pest']]);

        expect($run->fresh()->context_snapshot['repository'])
            ->default_branch->toBe('develop')
            ->test_commands->toBe(['php artisan test']);
    });

    it('sends an HTTPS clone address for the repository\'s remote', function (?string $remoteUrl, string $cloneUrl): void {
        $fixture = codingAgentFixture();
        $fixture['repository']->update(['remote_url' => $remoteUrl]);

        expect(startCodingRun($fixture)->context_snapshot['repository']['clone_url'])->toBe($cloneUrl);
    })->with([
        'an SSH remote' => ['git@github.com:acme/web.git', 'https://github.com/acme/web.git'],
        'a custom HTTPS remote' => ['https://git.example.test/acme/web.git', 'https://git.example.test/acme/web.git'],
    ]);

    it('runs as before for a coding agent on a task without a repository', function (): void {
        $fixture = codingAgentFixture(withRepository: false);

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBeNull()
            ->and($run->context_snapshot)->not->toHaveKeys(['repository', 'branch']);
    });

    it('gives no repository to an agent that does not write code', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::General);

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBeNull()
            ->and($run->context_snapshot)->not->toHaveKeys(['repository', 'branch']);
    });

    it('keeps the repository when a queued conversation run gets the latest messages', function (): void {
        $fixture = codingAgentFixture();
        $fixture['agentUser'] = $fixture['agent']->user;
        $conversation = Conversation::factory()->between($fixture['user'], $fixture['agentUser'])->create();
        ConversationMessage::factory()->from($fixture['agentUser'], $conversation)->question()->create(['task_id' => $fixture['task']->id]);
        $reply = fn (string $body) => app(ReplyToConversation::class)->handle($fixture['user'], $conversation, ReplyToConversationData::from(['body' => $body]));

        $reply('Use the new layout.');
        $reply('And keep the old colours.');

        $run = agentRuns($fixture)->where('conversation_id', $conversation->id)->sole();
        expect($run->repository_id)->toBe($fixture['repository']->id)
            ->and($run->context_snapshot['repository']['name'])->toBe('acme/web')
            ->and($run->context_snapshot['branch'])->toBe('kviqi/'.$fixture['task']->public_id)
            ->and(collect($run->context_snapshot['thread'])->last()['body'])->toBe('And keep the old colours.');
    });
});
