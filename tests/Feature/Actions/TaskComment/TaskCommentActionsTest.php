<?php

use App\Actions\Shared\Data\ToggleReactionData;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Actions\TaskComment\Data\UpdateTaskCommentData;
use App\Actions\TaskComment\DeleteTaskComment;
use App\Actions\TaskComment\ListTaskComments;
use App\Actions\TaskComment\ToggleTaskCommentReaction;
use App\Actions\TaskComment\UpdateTaskComment;
use App\Enums\ReactionEmoji;
use App\Events\StackWorkspaceChanged;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\TaskCommentReaction;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

/**
 * @return array{
 *     stack: Stack,
 *     user: User,
 *     member: User,
 *     container: Container,
 *     open: Status,
 *     task: Task
 * }
 */
function commentableTaskFixture(): array
{
    $fixture = taskFixture();
    $fixture['container']->users()->attach($fixture['user']);

    $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach($member);

    $task = Task::factory()->create([
        'container_id' => $fixture['container']->id,
        'status_id' => $fixture['open']->id,
    ]);

    return [
        'stack' => $fixture['stack'],
        'user' => $fixture['user'],
        'member' => $member,
        'container' => $fixture['container'],
        'open' => $fixture['open'],
        'task' => $task,
    ];
}

describe('CreateTaskComment action', function (): void {
    it('creates a root comment', function (): void {
        $fixture = commentableTaskFixture();

        $result = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Root comment body',
                'parent_public_id' => null,
                'mentioned_user_emails' => null,
            ]),
        );

        expect($result)->toBeInstanceOf(TaskCommentData::class);
        expect($result->body)->toBe('Root comment body');
        expect($result->parent_public_id)->toBeNull();
        expect($result->author->name)->toBe($fixture['user']->name);
        expect($result->author->email)->toBe($fixture['user']->email);
        expect($result->replies_count)->toBe(0);
        expect(TaskComment::query()->where('public_id', $result->public_id)->exists())->toBeTrue();
    });

    it('creates a reply to a root comment', function (): void {
        $fixture = commentableTaskFixture();

        $root = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Root',
                'parent_public_id' => null,
                'mentioned_user_emails' => null,
            ]),
        );

        $reply = app(CreateTaskComment::class)->handle(
            $fixture['member'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Reply to root',
                'parent_public_id' => $root->public_id,
                'mentioned_user_emails' => null,
            ]),
        );

        expect($reply->body)->toBe('Reply to root');
        expect($reply->parent_public_id)->toBe($root->public_id);
        expect(TaskComment::query()->where('public_id', $reply->public_id)->value('parent_id'))
            ->toBe(TaskComment::query()->where('public_id', $root->public_id)->value('id'));
    });

    it('rejects a reply to a reply', function (): void {
        $fixture = commentableTaskFixture();

        $root = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Root',
                'parent_public_id' => null,
                'mentioned_user_emails' => null,
            ]),
        );

        $reply = app(CreateTaskComment::class)->handle(
            $fixture['member'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Reply',
                'parent_public_id' => $root->public_id,
                'mentioned_user_emails' => null,
            ]),
        );

        expectValidationError(
            fn () => app(CreateTaskComment::class)->handle(
                $fixture['user'],
                $fixture['task'],
                CreateTaskCommentData::from([
                    'body' => 'Nested reply',
                    'parent_public_id' => $reply->public_id,
                    'mentioned_user_emails' => null,
                ]),
            ),
            'parent_public_id',
        );
    });

    it('persists mentions from mentioned_user_emails', function (): void {
        $fixture = commentableTaskFixture();

        $result = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Hey, please review this',
                'parent_public_id' => null,
                'mentioned_user_emails' => [$fixture['member']->email],
            ]),
        );

        expect($result->mentions)->toHaveCount(1);
        expect($result->mentions[0]->email)->toBe($fixture['member']->email);

        $comment = TaskComment::query()->where('public_id', $result->public_id)->firstOrFail();
        expect(
            TaskCommentMention::query()
                ->where('task_comment_id', $comment->id)
                ->where('mentioned_user_id', $fixture['member']->id)
                ->exists()
        )->toBeTrue();
    });

    it('finds people typed as @Name in the middle of a sentence', function (string $body, array $expectedNames): void {
        $fixture = commentableTaskFixture();
        $fixture['member']->update(['name' => 'Ann Lee']);
        User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Ann']);
        User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Mickey']);
        User::factory()->count(2)->create(['stack_id' => $fixture['stack']->id, 'name' => 'Sam']);

        $result = app(CreateTaskComment::class)->handle($fixture['user'], $fixture['task'], CreateTaskCommentData::from([
            'body' => $body,
            'parent_public_id' => null,
            'mentioned_user_emails' => null,
        ]));

        expect(collect($result->mentions)->pluck('name')->sort()->values()->all())->toBe($expectedNames);
    })->with([
        'lower case, then more text' => ['@mickey can you still see this?', ['Mickey']],
        'the longest name wins' => ['@Ann Lee what do you think? cc @Ann', ['Ann', 'Ann Lee']],
        'not part of an email address' => ['Mail mickey@example.com', []],
        'not part of a longer word' => ['@Mickeys idea', []],
        'a name two people share' => ['@Sam any thoughts?', []],
    ]);

    it('never mentions a connected tool, typed or by email', function (): void {
        $fixture = commentableTaskFixture();
        $tool = User::factory()->integration()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Deploy bot']);
        $comment = fn (?array $emails) => app(CreateTaskComment::class)->handle($fixture['user'], $fixture['task'], CreateTaskCommentData::from([
            'body' => '@Deploy bot did it pass?',
            'parent_public_id' => null,
            'mentioned_user_emails' => $emails,
        ]));

        expect($comment(null)->mentions)->toBe([]);
        expectValidationError(fn () => $comment([$tool->email]), 'mentioned_user_emails');
    });

    it('rejects mentions of users outside the stack', function (): void {
        $fixture = commentableTaskFixture();
        $outsider = User::factory()->create();

        expectValidationError(
            fn () => app(CreateTaskComment::class)->handle(
                $fixture['user'],
                $fixture['task'],
                CreateTaskCommentData::from([
                    'body' => 'Mention outsider',
                    'parent_public_id' => null,
                    'mentioned_user_emails' => [$outsider->email],
                ]),
            ),
            'mentioned_user_emails',
        );
    });
});

describe('ListTaskComments action', function (): void {
    it('nests replies under roots with replies_count', function (): void {
        $fixture = commentableTaskFixture();

        $root = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Root thread',
                'parent_public_id' => null,
                'mentioned_user_emails' => null,
            ]),
        );

        app(CreateTaskComment::class)->handle(
            $fixture['member'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'First reply',
                'parent_public_id' => $root->public_id,
                'mentioned_user_emails' => null,
            ]),
        );

        app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Second reply',
                'parent_public_id' => $root->public_id,
                'mentioned_user_emails' => null,
            ]),
        );

        $listed = app(ListTaskComments::class)->handle($fixture['user'], $fixture['task']);

        expect($listed)->toHaveCount(1);
        expect($listed->first()->public_id)->toBe($root->public_id);
        expect($listed->first()->replies_count)->toBe(2);
        expect($listed->first()->replies)->toHaveCount(2);
        expect(collect($listed->first()->replies)->pluck('body')->all())->toBe([
            'First reply',
            'Second reply',
        ]);
    });

    it('omits soft-deleted roots and their replies from the list', function (): void {
        $fixture = commentableTaskFixture();

        $root = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Deleted root',
        ]);
        TaskComment::factory()->reply($root)->create([
            'user_id' => $fixture['member']->id,
            'body' => 'Orphaned reply',
        ]);

        $kept = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Kept root',
        ]);

        app(DeleteTaskComment::class)->handle($root);

        $listed = app(ListTaskComments::class)->handle($fixture['user'], $fixture['task']);

        expect($listed)->toHaveCount(1);
        expect($listed->first()->public_id)->toBe($kept->public_id);
        expect($listed->pluck('public_id')->all())->not->toContain($root->public_id);
        expect(
            collect($listed->first()->replies)->pluck('body')->all()
        )->not->toContain('Orphaned reply');
    });

    it('omits soft-deleted replies under an active root', function (): void {
        $fixture = commentableTaskFixture();

        $root = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Active root',
        ]);
        $aliveReply = TaskComment::factory()->reply($root)->create([
            'user_id' => $fixture['member']->id,
            'body' => 'Alive reply',
        ]);
        $deletedReply = TaskComment::factory()->reply($root)->create([
            'user_id' => $fixture['member']->id,
            'body' => 'Deleted reply',
        ]);

        app(DeleteTaskComment::class)->handle($deletedReply);

        $listed = app(ListTaskComments::class)->handle($fixture['user'], $fixture['task']);

        expect($listed)->toHaveCount(1);
        expect($listed->first()->replies_count)->toBe(1);
        expect($listed->first()->replies[0]->public_id)->toBe($aliveReply->public_id);
        expect(collect($listed->first()->replies)->pluck('public_id')->all())
            ->not->toContain($deletedReply->public_id);
    });
});

describe('UpdateTaskComment action', function (): void {
    it('lets the author update body, sets edited_at, and re-syncs mentions', function (): void {
        $fixture = commentableTaskFixture();
        $otherMember = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($otherMember);

        $comment = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $fixture['task'],
            CreateTaskCommentData::from([
                'body' => 'Original body',
                'parent_public_id' => null,
                'mentioned_user_emails' => [$fixture['member']->email],
            ]),
        );

        $model = TaskComment::query()->where('public_id', $comment->public_id)->firstOrFail();
        expect($model->edited_at)->toBeNull();

        $updated = app(UpdateTaskComment::class)->handle(
            $fixture['user'],
            $model,
            UpdateTaskCommentData::from([
                'body' => 'Updated body',
                'mentioned_user_emails' => [$otherMember->email],
            ]),
        );

        expect($updated->body)->toBe('Updated body');
        expect($updated->edited_at)->not->toBeNull();
        expect($updated->mentions)->toHaveCount(1);
        expect($updated->mentions[0]->email)->toBe($otherMember->email);

        $fresh = $model->fresh(['mentions']);
        expect($fresh->edited_at)->not->toBeNull();
        expect($fresh->mentions)->toHaveCount(1);
        expect($fresh->mentions->first()->mentioned_user_id)->toBe($otherMember->id);
        expect(
            TaskCommentMention::query()
                ->where('task_comment_id', $model->id)
                ->where('mentioned_user_id', $fixture['member']->id)
                ->exists()
        )->toBeFalse();
    });
});

describe('DeleteTaskComment action', function (): void {
    it('lets the author soft-delete their comment', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['member']->id,
            'body' => 'Delete me',
        ]);

        expect(Gate::forUser($fixture['member'])->allows('delete', $comment))->toBeTrue();

        app(DeleteTaskComment::class)->handle($comment);

        expect(TaskComment::query()->whereKey($comment->id)->exists())->toBeFalse();
        expect(TaskComment::withTrashed()->find($comment->id)?->deleted_at)->not->toBeNull();
    });

    it('lets a stack admin soft-delete another users comment', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['member']->id,
            'body' => 'Admin can remove this',
        ]);

        expect(Gate::forUser($fixture['user'])->allows('delete', $comment))->toBeTrue();
        expect(Gate::forUser($fixture['member'])->allows('delete', $comment))->toBeTrue();

        $otherMember = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($otherMember);
        expect(Gate::forUser($otherMember)->allows('delete', $comment))->toBeFalse();

        app(DeleteTaskComment::class)->handle($comment);

        expect(TaskComment::withTrashed()->find($comment->id)?->deleted_at)->not->toBeNull();
    });
});

describe('ToggleTaskCommentReaction action', function (): void {
    it('adds a reaction', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
        ]);

        $result = app(ToggleTaskCommentReaction::class)->handle(
            $fixture['member'],
            $comment,
            ToggleReactionData::from(['emoji' => ReactionEmoji::ThumbsUp->value]),
        );

        expect($result->reactions)->toHaveCount(1);
        expect($result->reactions[0]->emoji)->toBe(ReactionEmoji::ThumbsUp);
        expect($result->reactions[0]->count)->toBe(1);
        expect($result->reactions[0]->reacted_by_me)->toBeTrue();
        expect(
            TaskCommentReaction::query()
                ->where('task_comment_id', $comment->id)
                ->where('user_id', $fixture['member']->id)
                ->where('emoji', ReactionEmoji::ThumbsUp)
                ->exists()
        )->toBeTrue();
    });

    it('toggles the same emoji off', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
        ]);

        app(ToggleTaskCommentReaction::class)->handle(
            $fixture['member'],
            $comment,
            ToggleReactionData::from(['emoji' => ReactionEmoji::Heart->value]),
        );

        $result = app(ToggleTaskCommentReaction::class)->handle(
            $fixture['member'],
            $comment,
            ToggleReactionData::from(['emoji' => ReactionEmoji::Heart->value]),
        );

        expect($result->reactions)->toBeEmpty();
        expect(
            TaskCommentReaction::query()
                ->where('task_comment_id', $comment->id)
                ->where('user_id', $fixture['member']->id)
                ->exists()
        )->toBeFalse();
    });

    it('replaces a different emoji so there is still one reaction per user', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['user']->id,
        ]);

        app(ToggleTaskCommentReaction::class)->handle(
            $fixture['member'],
            $comment,
            ToggleReactionData::from(['emoji' => ReactionEmoji::ThumbsUp->value]),
        );

        $result = app(ToggleTaskCommentReaction::class)->handle(
            $fixture['member'],
            $comment,
            ToggleReactionData::from(['emoji' => ReactionEmoji::Laugh->value]),
        );

        expect($result->reactions)->toHaveCount(1);
        expect($result->reactions[0]->emoji)->toBe(ReactionEmoji::Laugh);
        expect($result->reactions[0]->count)->toBe(1);
        expect(
            TaskCommentReaction::query()
                ->where('task_comment_id', $comment->id)
                ->where('user_id', $fixture['member']->id)
                ->count()
        )->toBe(1);
        expect(
            TaskCommentReaction::query()
                ->where('task_comment_id', $comment->id)
                ->where('user_id', $fixture['member']->id)
                ->value('emoji')
        )->toBe(ReactionEmoji::Laugh);
    });

    it('rejects an invalid emoji', function (): void {
        expectValidationError(
            fn () => ToggleReactionData::validate(['emoji' => 'wave']),
            'emoji',
        );
    });
});

describe('TaskComment authorization', function (): void {
    it('denies viewing a task the user cannot access', function (): void {
        $fixture = stackFixture();
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 0]);
        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $open->id,
        ]);

        expect(Gate::forUser($fixture['member'])->denies('view', $task))->toBeTrue();
        expect(Gate::forUser($fixture['admin'])->allows('view', $task))->toBeTrue();
    });

    it('only allows the author to update a comment', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['member']->id,
        ]);

        expect(Gate::forUser($fixture['member'])->allows('update', $comment))->toBeTrue();
        expect(Gate::forUser($fixture['user'])->allows('update', $comment))->toBeFalse();
    });

    it('allows stack admins to delete comments they did not author', function (): void {
        $fixture = commentableTaskFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['member']->id,
        ]);

        expect(Gate::forUser($fixture['user'])->allows('delete', $comment))->toBeTrue();
        expect($fixture['user']->isStackAdmin())->toBeTrue();
    });
});

describe('comment broadcasts', function (): void {
    it('tell the stack which task an edited, reacted to or deleted comment is on', function (): void {
        $fixture = commentableTaskFixture();
        $comment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['user']->id]);
        $commentHint = fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === [
            'task_public_id' => $fixture['task']->public_id,
            'subject' => 'comment',
            'public_id' => $comment->public_id,
        ];
        Event::fake([StackWorkspaceChanged::class]);

        app(UpdateTaskComment::class)->handle($fixture['user'], $comment, UpdateTaskCommentData::from(['body' => 'Edited', 'mentioned_user_emails' => []]));
        app(ToggleTaskCommentReaction::class)->handle($fixture['member'], $comment, ToggleReactionData::from(['emoji' => ReactionEmoji::ThumbsUp->value]));
        app(DeleteTaskComment::class)->handle($comment);

        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 3);
        Event::assertDispatched(StackWorkspaceChanged::class, $commentHint);
        Event::assertNotDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => ! $commentHint($event));
    });
});
