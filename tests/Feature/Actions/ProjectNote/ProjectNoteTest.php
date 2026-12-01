<?php

use App\Actions\Container\ListProjectActivity;
use App\Actions\ProjectNote\CreateProjectNote;
use App\Actions\ProjectNote\Data\CreateProjectNoteData;
use App\Actions\ProjectNote\Data\PinProjectNoteData;
use App\Actions\ProjectNote\Data\UpdateProjectNoteData;
use App\Actions\ProjectNote\ListProjectNotes;
use App\Actions\ProjectNote\PinProjectNote;
use App\Actions\ProjectNote\ToggleProjectNoteReaction;
use App\Actions\ProjectNote\UpdateProjectNote;
use App\Actions\Shared\Data\ToggleReactionData;
use App\Enums\ReactionEmoji;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * A project with a member on it who posts, and a stack admin.
 *
 * @return array{project: Container, member: User, admin: User}
 */
function noticeBoardFixture(): array
{
    $stack = Stack::factory()->create();
    $project = Container::factory()->project()->create(['stack_id' => $stack->id]);
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $project->users()->attach($member);

    return [
        'project' => $project,
        'member' => $member,
        'admin' => User::factory()->stackAdmin()->create(['stack_id' => $stack->id]),
    ];
}

/**
 * @return list<string>
 */
function noteBodies(Container $project, User $viewer, ?int $limit = null): array
{
    return collect(app(ListProjectNotes::class)->handle($project, $viewer, $limit)->all())
        ->pluck('body')
        ->all();
}

describe('the notice board', function (): void {
    it('posts a note on a project, pinned when asked, and refuses one on a sprint', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();

        $note = app(CreateProjectNote::class)->handle($member, $project, CreateProjectNoteData::from([
            'body' => '  Weekly meeting on Mondays at 10.  ',
            'pinned' => true,
        ]));

        expect($note->body)->toBe('Weekly meeting on Mondays at 10.')
            ->and($note->pinned_at)->not->toBeNull()
            ->and($note->user_id)->toBe($member->id);

        $sprint = Container::factory()->sprint()->create(['stack_id' => $project->stack_id]);
        expectValidationError(
            fn () => app(CreateProjectNote::class)->handle($member, $sprint, CreateProjectNoteData::from(['body' => 'Hi'])),
            'body',
        );
    });

    it('lists pinned notes first, newest pinned on top, then the rest newest first', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();
        $post = fn (string $body, array $attributes = []) => ProjectNote::factory()
            ->for($project)
            ->for($member)
            ->create(['body' => $body, ...$attributes]);

        $post('Old', ['created_at' => now()->subDays(3)]);
        $post('Pinned long ago', ['pinned_at' => now()->subDays(2), 'created_at' => now()->subDays(5)]);
        $post('New', ['created_at' => now()->subDay()]);
        $post('Pinned now', ['pinned_at' => now(), 'created_at' => now()->subDays(4)]);
        $post('Taken down')->delete();
        ProjectNote::factory()->create(['body' => 'Another project']);

        expect(noteBodies($project, $member))->toBe(['Pinned now', 'Pinned long ago', 'New', 'Old'])
            ->and(noteBodies($project, $member, 3))->toBe(['Pinned now', 'Pinned long ago', 'New']);
    });

    it('shows every pinned note on the board, then a page of the latest, and says when there are older ones', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();
        $post = fn (string $body, array $attributes = []) => ProjectNote::factory()
            ->for($project)
            ->for($member)
            ->create(['body' => $body, ...$attributes]);
        $post('Oldest', ['created_at' => now()->subDays(3)]);
        $post('Older', ['created_at' => now()->subDays(2)]);
        $post('Newest', ['created_at' => now()->subDay()]);
        $post('Pinned', ['pinned_at' => now(), 'created_at' => now()->subDays(9)]);
        $bodies = fn ($notes) => collect($notes->all())->pluck('body')->all();

        $page = app(ListProjectNotes::class)->board($project, $member, latest: 2);
        $all = app(ListProjectNotes::class)->board($project, $member, latest: 3);

        expect($bodies($page->pinned))->toBe(['Pinned'])
            ->and($bodies($page->latest))->toBe(['Newest', 'Older'])
            ->and($page->has_older)->toBeTrue()
            ->and($bodies($all->latest))->toBe(['Newest', 'Older', 'Oldest'])
            ->and($all->has_older)->toBeFalse();
    });

    it('marks a note edited only when its text changes, and pins or unpins it', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();
        $note = ProjectNote::factory()->for($project)->for($member)->create(['body' => 'Docs: link']);

        app(UpdateProjectNote::class)->handle($member, $note, UpdateProjectNoteData::from(['body' => ' Docs: link ']));
        expect($note->fresh()->edited_at)->toBeNull();

        app(UpdateProjectNote::class)->handle($member, $note, UpdateProjectNoteData::from(['body' => 'Docs: new link']));
        expect($note->fresh()->body)->toBe('Docs: new link')
            ->and($note->fresh()->edited_at)->not->toBeNull();

        app(PinProjectNote::class)->handle($member, $note, PinProjectNoteData::from(['pinned' => true]));
        expect($note->fresh()->pinned_at)->not->toBeNull();
        app(PinProjectNote::class)->handle($member, $note, PinProjectNoteData::from(['pinned' => false]));
        expect($note->fresh()->pinned_at)->toBeNull();
    });

    it('keeps one reaction each: the same emoji takes it back, another replaces it', function (): void {
        ['project' => $project, 'member' => $member, 'admin' => $admin] = noticeBoardFixture();
        $note = ProjectNote::factory()->for($project)->for($member)->create();
        $react = fn (User $user, ReactionEmoji $emoji) => app(ToggleProjectNoteReaction::class)
            ->handle($user, $note, ToggleReactionData::from(['emoji' => $emoji->value]));
        $reactions = fn (User $viewer) => collect(app(ListProjectNotes::class)->handle($project, $viewer)->first()->reactions)
            ->map(fn ($summary) => [$summary->emoji, $summary->count, $summary->reacted_by_me])
            ->all();

        $react($member, ReactionEmoji::ThumbsUp);
        $react($admin, ReactionEmoji::ThumbsUp);
        expect($reactions($member))->toBe([[ReactionEmoji::ThumbsUp, 2, true]]);

        $react($member, ReactionEmoji::Heart);
        expect($reactions($admin))->toBe([
            [ReactionEmoji::Heart, 1, false],
            [ReactionEmoji::ThumbsUp, 1, true],
        ]);

        $react($member, ReactionEmoji::Heart);
        expect($reactions($member))->toBe([[ReactionEmoji::ThumbsUp, 1, false]]);
    });

    it('lets only the author edit, the author or a stack admin take a note down, and anyone on the stack pin', function (): void {
        ['project' => $project, 'member' => $member, 'admin' => $admin] = noticeBoardFixture();
        $note = ProjectNote::factory()->for($project)->for($member)->create();
        $colleague = User::factory()->create(['stack_id' => $project->stack_id]);

        expect(Gate::forUser($member)->allows('update', $note))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $note))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $note))->toBeTrue()
            ->and(Gate::forUser($colleague)->allows('delete', $note))->toBeFalse()
            ->and(Gate::forUser($colleague)->allows('pin', $note))->toBeTrue()
            ->and(Gate::forUser(User::factory()->create())->allows('pin', $note))->toBeFalse();
    });

    it('finds a note only for someone who can see its project', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();
        $note = ProjectNote::factory()->for($project)->for($member)->create();

        $this->actingAs($member);
        expect((new ProjectNote)->resolveRouteBinding($note->public_id)?->is($note))->toBeTrue();

        $this->actingAs(User::factory()->create());
        expect((new ProjectNote)->resolveRouteBinding($note->public_id))->toBeNull();
    });

    it('shows a posted note in what changed lately', function (): void {
        ['project' => $project, 'member' => $member] = noticeBoardFixture();
        ProjectNote::factory()->for($project)->for($member)->create(['body' => 'The CMS docs are up']);

        $activity = app(ListProjectActivity::class)->handle($project)->first();

        expect($activity->kind)->toBe('noted')
            ->and($activity->subject_kind)->toBe('note')
            ->and($activity->subject_label)->toBe('The CMS docs are up')
            ->and($activity->actor->name)->toBe($member->name);
    });
});
