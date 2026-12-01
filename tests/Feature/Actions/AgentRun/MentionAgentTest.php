<?php

use App\Actions\AgentRun\GetAgentRun;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Actions\TaskComment\Data\UpdateTaskCommentData;
use App\Actions\TaskComment\DeleteTaskComment;
use App\Actions\TaskComment\Helpers\StartMentionedAgents;
use App\Actions\TaskComment\UpdateTaskComment;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param  array<string, mixed>  $fixture
 * @param  list<string>  $mentionedEmails
 */
function commentOnTask(array $fixture, string $body, array $mentionedEmails = [], ?string $parentPublicId = null, ?User $author = null): TaskCommentData
{
    return app(CreateTaskComment::class)->handle($author ?? $fixture['user'], $fixture['task'], CreateTaskCommentData::from([
        'body' => $body,
        'parent_public_id' => $parentPublicId,
        'mentioned_user_emails' => $mentionedEmails,
    ]));
}

/**
 * @param  array<string, mixed>  $fixture
 * @return Builder<AiRun>
 */
function taskRuns(array $fixture): Builder
{
    return AiRun::query()->where('task_id', $fixture['task']->id);
}

function commentId(string $publicId): int
{
    return TaskComment::query()->where('public_id', $publicId)->value('id');
}

/**
 * @param  array<string, mixed>  $fixture
 */
function answerFromAgent(array $fixture, string $answer): TaskComment
{
    finishRun($fixture, AgentRunStatus::Succeeded, $answer);

    return TaskComment::query()->where('task_id', $fixture['task']->id)->where('body', $answer)->sole();
}

describe('tagging an agent in a comment', function (): void {
    it('starts a run that answers the comment', function (): void {
        $fixture = agentTaskFixture();

        $comment = commentOnTask($fixture, 'Which database should we use?', [$fixture['agent']->user->email]);

        $run = taskRuns($fixture)->sole();
        expect($run->agent_id)->toBe($fixture['agent']->id);
        expect($run->requested_by)->toBe($fixture['user']->id);
        expect($run->comment_id)->toBe(commentId($comment->public_id));
        expect($run->prompt)->toBe(StartMentionedAgents::PROMPT);
        expect($run->context_snapshot['thread'])->toBe([
            ['author' => $fixture['user']->name, 'body' => 'Which database should we use?'],
        ]);
    });

    it('gives the run the thread so far when the tag is in a reply', function (): void {
        $fixture = agentTaskFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $root = commentOnTask($fixture, 'Postgres or MySQL?', author: $colleague);

        commentOnTask($fixture, 'What do you think?', [$fixture['agent']->user->email], $root->public_id);

        expect(taskRuns($fixture)->sole()->context_snapshot['thread'])->toBe([
            ['author' => $colleague->name, 'body' => 'Postgres or MySQL?'],
            ['author' => $fixture['user']->name, 'body' => 'What do you think?'],
        ]);
    });

    it('starts a run when an edit adds the tag, and not again on a later edit', function (): void {
        $fixture = agentTaskFixture();
        $email = $fixture['agent']->user->email;
        $created = commentOnTask($fixture, 'Which database should we use?');
        $comment = TaskComment::query()->where('public_id', $created->public_id)->firstOrFail();
        $edit = fn (string $body, array $emails) => app(UpdateTaskComment::class)->handle($fixture['user'], $comment, UpdateTaskCommentData::from([
            'body' => $body,
            'mentioned_user_emails' => $emails,
        ]));

        expect(taskRuns($fixture)->count())->toBe(0);

        $edit('Which database should we use? Frank?', [$email]);
        $run = taskRuns($fixture)->sole();
        expect($run->comment_id)->toBe($comment->id);
        expect($run->context_snapshot['thread'][0]['body'])->toBe('Which database should we use? Frank?');

        $edit('Which database should we use?', []);
        $edit('Which database should we use, Frank?', [$email]);
        expect(taskRuns($fixture)->count())->toBe(1);
    });

    it('starts nothing when an agent writes the comment', function (): void {
        $fixture = agentTaskFixture();
        $agentAuthor = $fixture['agent']->user;
        $agentOwnedByTheAuthor = AiAgent::factory()->ownedBy($agentAuthor)->create();
        $otherAgentOfTheSameOwner = AiAgent::factory()->ownedBy($fixture['user'])->create();

        commentOnTask(
            $fixture,
            'Asking the others.',
            [$agentOwnedByTheAuthor->user->email, $otherAgentOfTheSameOwner->user->email],
            author: $agentAuthor,
        );

        expect(taskRuns($fixture)->count())->toBe(0);
    });

    it('starts nothing for someone else\'s agent and still posts the comment', function (): void {
        $fixture = agentTaskFixture();
        $someoneElses = AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();

        $comment = commentOnTask($fixture, 'Can you look?', [$someoneElses->user->email]);

        expect(TaskComment::query()->where('public_id', $comment->public_id)->exists())->toBeTrue();
        expect(taskRuns($fixture)->count())->toBe(0);
    });
});

describe('an agent answering a tag', function (): void {
    it('replies under the comment that tagged it', function (): void {
        $fixture = agentTaskFixture();
        $root = commentOnTask($fixture, 'Which database should we use?', [$fixture['agent']->user->email]);

        $answer = answerFromAgent($fixture, 'Use Postgres.');

        expect($answer->user_id)->toBe($fixture['agent']->user_id);
        expect($answer->parent_id)->toBe(commentId($root->public_id));
    });

    it('keeps on the run the comment that tagged it and the comment it answered in', function (): void {
        $fixture = agentTaskFixture();
        $tag = commentOnTask($fixture, 'Which database should we use?', [$fixture['agent']->user->email]);

        $answer = answerFromAgent($fixture, 'Use Postgres.');

        $run = app(GetAgentRun::class)->handle(taskRuns($fixture)->sole());
        expect($run->comment_public_id)->toBe($tag->public_id);
        expect($run->result_comment_public_id)->toBe($answer->public_id);
    });

    it('points to the run\'s steps when it could not finish', function (): void {
        $fixture = agentTaskFixture();
        commentOnTask($fixture, 'Which database should we use?', [$fixture['agent']->user->email]);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'claude_error');

        $run = taskRuns($fixture)->sole();
        expect(TaskComment::query()->findOrFail($run->result_comment_id)->body)
            ->toBe("I couldn't finish this (claude_error). Open the run's steps in this task's conversation for the details.");
    });

    it('replies under the thread root when the tag was in a reply', function (): void {
        $fixture = agentTaskFixture();
        $root = commentOnTask($fixture, 'Postgres or MySQL?');
        commentOnTask($fixture, 'Frank, what do you think?', [$fixture['agent']->user->email], $root->public_id);

        $answer = answerFromAgent($fixture, 'Use Postgres.');

        expect($answer->parent_id)->toBe(commentId($root->public_id));
    });

    it('answers at the top level when the thread was deleted', function (): void {
        $fixture = agentTaskFixture();
        $root = commentOnTask($fixture, 'Postgres or MySQL?');
        commentOnTask($fixture, 'Frank, what do you think?', [$fixture['agent']->user->email], $root->public_id);
        app(DeleteTaskComment::class)->handle(TaskComment::query()->where('public_id', $root->public_id)->firstOrFail());

        $answer = answerFromAgent($fixture, 'Use Postgres.');

        expect($answer->parent_id)->toBeNull();
    });
});
