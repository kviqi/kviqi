<?php

use App\Actions\Bookmark\AddBookmark;
use App\Actions\Bookmark\Data\AddBookmarkData;
use App\Actions\Bookmark\Data\BookmarkData;
use App\Actions\Bookmark\Data\ReorderBookmarksData;
use App\Actions\Bookmark\Helpers\BuildBookmarkData;
use App\Actions\Bookmark\ListBookmarks;
use App\Actions\Bookmark\RemoveBookmark;
use App\Actions\Bookmark\ReorderBookmarks;
use App\Actions\Container\DeleteContainer;
use App\Actions\Conversation\LeaveChat;
use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\DeleteSprintSeries;
use App\Enums\BookmarkKind;
use App\Enums\BookmarkTab;
use App\Enums\ContainerType;
use App\Enums\ConversationKind;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

/**
 * Bookmark the target and return it as the API does.
 */
function bookmark(User $user, Container|Conversation|SprintSeries $target, ?BookmarkTab $tab = null): BookmarkData
{
    return app(BuildBookmarkData::class)->dataOf(app(AddBookmark::class)->handle($user, AddBookmarkData::from([
        'kind' => $target->getMorphClass(),
        'target_public_id' => $target->public_id,
        'tab' => $tab?->value,
    ])), $user);
}

/**
 * A sprint series made by the fixture's member: its first sprint runs 1–14 July 2026, and a
 * second, which everyone in the stack can see, runs 15–28 July.
 *
 * @param  array<string, mixed>  $fixture  from `sprintSeriesFixture()`
 * @return array{series: SprintSeries, first: Container, second: Container}
 */
function bookmarkableSprintSeries(array $fixture): array
{
    $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
        'name' => 'Platform',
        'status_set_key' => $fixture['set']->key,
        'start_date' => '2026-07-01',
        'length_days' => 14,
        'first_sprint_name' => null,
    ]));
    $series = SprintSeries::query()->where('public_id', $seriesData->public_id)->firstOrFail();
    $first = $series->latestSprint()->firstOrFail();
    $second = Container::factory()->sprint()->create([
        'stack_id' => $fixture['stack']->id,
        'status_set_id' => $fixture['set']->id,
        'visibility' => 'stack',
        'sprint_series_id' => $series->id,
        'series_sequence' => (int) $first->series_sequence + 1,
        'start_date' => '2026-07-15',
        'end_date' => '2026-07-28',
    ]);

    return compact('series', 'first', 'second');
}

/**
 * @return list<string>
 */
function bookmarkNames(User $user): array
{
    return app(ListBookmarks::class)->handle($user)->pluck('name')->all();
}

describe('AddBookmark action', function (): void {
    it('bookmarks a container the person can see, after their other bookmarks', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['type' => ContainerType::Project, 'name' => 'Website']);
        $fixture['container']->users()->attach($fixture['member']);
        $other = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'visibility' => 'stack']);
        bookmark($fixture['member'], $other);

        $result = bookmark($fixture['member'], $fixture['container']);

        expect($result->kind)->toBe(BookmarkKind::Container);
        expect($result->target_public_id)->toBe($fixture['container']->public_id);
        expect($result->name)->toBe('Website');
        expect($result->container_type)->toBe(ContainerType::Project);
        expect($result->unread_count)->toBeNull();
        expect(Bookmark::query()->where('public_id', $result->public_id)->sole())
            ->user_id->toBe($fixture['member']->id)
            ->stack_id->toBe($fixture['stack']->id)
            ->sort_order->toBe(1);
    });

    it('bookmarks a direct conversation with an agent, named after the agent with its picture and unread count', function (): void {
        $fixture = agentConversationFixture();
        $fixture['agentUser']->forceFill(['avatar_emoji' => '🦊'])->save();
        ConversationMessage::factory()->from($fixture['agentUser'], $fixture['conversation'])->count(2)->create();

        $result = bookmark($fixture['user'], $fixture['conversation']);

        expect($result->kind)->toBe(BookmarkKind::Conversation);
        expect($result->target_public_id)->toBe($fixture['conversation']->public_id);
        expect($result->name)->toBe($fixture['agentUser']->name);
        expect($result->conversation_kind)->toBe(ConversationKind::Direct);
        expect($result->avatar_emoji)->toBe('🦊');
        expect($result->unread_count)->toBe(2);
        expect($result->container_type)->toBeNull();
    });

    it('names a bookmarked chat by its title', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agent']->user)->create(['title' => 'Release plan']);

        $result = bookmark($fixture['user'], $chat);

        expect($result->name)->toBe('Release plan');
        expect($result->conversation_kind)->toBe(ConversationKind::Chat);
    });

    it('returns the same bookmark when the target is bookmarked again', function (): void {
        $fixture = stackFixture();

        $first = bookmark($fixture['admin'], $fixture['container']);
        $second = bookmark($fixture['admin'], $fixture['container']);

        expect($second->public_id)->toBe($first->public_id);
        expect(Bookmark::query()->where('user_id', $fixture['admin']->id)->count())->toBe(1);
    });

    it('refuses a container the person cannot see', function (): void {
        $fixture = stackFixture();

        expectValidationError(fn () => bookmark($fixture['member'], $fixture['container']), 'target_public_id');
        expect(Bookmark::query()->where('user_id', $fixture['member']->id)->exists())->toBeFalse();
    });

    it('refuses a container in another stack, even for a platform admin', function (): void {
        $fixture = stackFixture();
        $admin = User::factory()->admin()->create(['stack_id' => Stack::factory()->create()->id]);

        expectValidationError(fn () => bookmark($admin, $fixture['container']), 'target_public_id');
    });

    it('refuses a conversation the person is not in', function (): void {
        $fixture = agentConversationFixture();
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expectValidationError(fn () => bookmark($outsider, $fixture['conversation']), 'target_public_id');
    });

    it('bookmarks several tabs of one project, each its own bookmark opening that tab', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['type' => ContainerType::Project, 'name' => 'Website']);

        $page = bookmark($fixture['admin'], $fixture['container']);
        $tasks = bookmark($fixture['admin'], $fixture['container'], BookmarkTab::Tasks);
        $chat = bookmark($fixture['admin'], $fixture['container'], BookmarkTab::Chat);
        $tasksAgain = bookmark($fixture['admin'], $fixture['container'], BookmarkTab::Tasks);

        expect([$page->tab, $tasks->tab, $chat->tab])->toBe([null, BookmarkTab::Tasks, BookmarkTab::Chat]);
        expect(collect([$page, $tasks, $chat])->pluck('public_id')->unique())->toHaveCount(3);
        expect($tasksAgain->public_id)->toBe($tasks->public_id);
        expect($chat->container_public_id)->toBe($fixture['container']->public_id);
        expect(app(ListBookmarks::class)->handle($fixture['admin'])->pluck('tab')->all())
            ->toBe([null, BookmarkTab::Tasks, BookmarkTab::Chat]);
    });

    it('refuses a tab of a container that is not a project', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['type' => ContainerType::List]);

        expectValidationError(fn () => bookmark($fixture['admin'], $fixture['container'], BookmarkTab::Tasks), 'tab');
        expect(Bookmark::query()->where('user_id', $fixture['admin']->id)->exists())->toBeFalse();
    });

    it('bookmarks a sprint series, which opens whichever sprint is its latest', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
        $fixture = sprintSeriesFixture();
        ['series' => $series, 'first' => $first, 'second' => $second] = bookmarkableSprintSeries($fixture);

        $result = bookmark($fixture['member'], $series);

        expect($result->kind)->toBe(BookmarkKind::SprintSeries);
        expect($result->target_public_id)->toBe($series->public_id);
        expect($result->name)->toBe('Platform');
        expect($result->container_type)->toBe(ContainerType::Sprint);
        expect($result->container_public_id)->toBe($first->public_id);

        Date::setTestNow(CarbonImmutable::parse('2026-07-16'));

        expect(app(ListBookmarks::class)->handle($fixture['member'])->sole()->container_public_id)
            ->toBe($second->public_id);

        Date::setTestNow(CarbonImmutable::parse('2026-08-10'));

        expect(app(ListBookmarks::class)->handle($fixture['member'])->sole()->container_public_id)
            ->toBe($second->public_id);
    });

    it('orders a series by sprint number, not by the text of that number', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-06-01'));
        $fixture = sprintSeriesFixture();
        ['series' => $series, 'first' => $ninth, 'second' => $tenth] = bookmarkableSprintSeries($fixture);
        $ninth->update([
            'series_sequence' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-14',
        ]);
        $tenth->update([
            'series_sequence' => 10,
            'start_date' => '2026-09-15',
            'end_date' => '2026-09-28',
        ]);

        expect(bookmark($fixture['member'], $series)->container_public_id)->toBe($ninth->public_id);

        Date::setTestNow(CarbonImmutable::parse('2026-10-01'));

        expect(app(ListBookmarks::class)->handle($fixture['member'])->sole()->container_public_id)
            ->toBe($tenth->public_id);
    });

    it('refuses a sprint series the person can see nothing of', function (): void {
        $fixture = sprintSeriesFixture();
        ['series' => $series, 'second' => $second] = bookmarkableSprintSeries($fixture);
        $second->update(['visibility' => 'invited']);
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expectValidationError(fn () => bookmark($outsider, $series), 'target_public_id');
    });
});

describe('ListBookmarks action', function (): void {
    it('lists the person\'s bookmarks in their order', function (): void {
        $fixture = stackFixture();
        $second = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Second']);
        $fixture['container']->update(['name' => 'First']);
        Bookmark::factory()->of($fixture['admin'], $second)->create(['sort_order' => 1]);
        Bookmark::factory()->of($fixture['admin'], $fixture['container'])->create(['sort_order' => 0]);

        expect(bookmarkNames($fixture['admin']))->toBe(['First', 'Second']);
    });

    it('leaves out containers the person lost access to, other people\'s bookmarks and other stacks', function (): void {
        $fixture = stackFixture();
        $fixture['container']->users()->attach($fixture['member']);
        $kept = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'visibility' => 'stack', 'name' => 'Kept']);
        bookmark($fixture['member'], $fixture['container']);
        bookmark($fixture['member'], $kept);
        bookmark($fixture['admin'], Container::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Admin only']));
        $elsewhere = Container::factory()->create(['name' => 'Other stack']);
        Bookmark::factory()->of($fixture['member'], $elsewhere)->create(['stack_id' => $elsewhere->stack_id]);

        $fixture['container']->users()->detach($fixture['member']);

        expect(bookmarkNames($fixture['member']))->toBe(['Kept']);
    });

    it('leaves out conversations the person is no longer in', function (): void {
        $fixture = agentTaskFixture();
        $chat = Conversation::factory()->chat($fixture['user'], $fixture['agent']->user)->create();
        bookmark($fixture['user'], $chat);

        $chat->participants()->where('user_id', $fixture['user']->id)->delete();

        expect(bookmarkNames($fixture['user']))->toBe([]);
    });
});

describe('RemoveBookmark action', function (): void {
    it('removes the bookmark, which only its owner may do', function (): void {
        $fixture = stackFixture();
        $result = bookmark($fixture['member'], Container::factory()->create(['stack_id' => $fixture['stack']->id, 'visibility' => 'stack']));
        $bookmark = Bookmark::query()->where('public_id', $result->public_id)->sole();

        expect(Gate::forUser($fixture['admin'])->allows('delete', $bookmark))->toBeFalse();
        expect(Gate::forUser($fixture['member'])->allows('delete', $bookmark))->toBeTrue();

        app(RemoveBookmark::class)->handle($bookmark);

        expect(Bookmark::query()->whereKey($bookmark->id)->exists())->toBeFalse();
    });
});

describe('ReorderBookmarks action', function (): void {
    it('puts the bookmarks in the given order and keeps unlisted ones after them', function (): void {
        $fixture = stackFixture();
        $make = fn (string $name): Container => Container::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => $name]);
        $a = bookmark($fixture['admin'], $make('A'));
        $b = bookmark($fixture['admin'], $make('B'));
        $c = bookmark($fixture['admin'], $make('C'));

        app(ReorderBookmarks::class)->handle($fixture['admin'], ReorderBookmarksData::from([
            'bookmark_public_ids' => [$c->public_id, $a->public_id],
        ]));

        expect(bookmarkNames($fixture['admin']))->toBe(['C', 'A', 'B']);
        expect(Bookmark::query()->where('public_id', $b->public_id)->value('sort_order'))->toBe(2);
    });

    it('refuses an id that is not one of the person\'s bookmarks', function (): void {
        $fixture = stackFixture();
        $own = bookmark($fixture['admin'], $fixture['container']);
        $someoneElses = bookmark($fixture['member'], Container::factory()->create(['stack_id' => $fixture['stack']->id, 'visibility' => 'stack']));

        expectValidationError(fn () => app(ReorderBookmarks::class)->handle($fixture['admin'], ReorderBookmarksData::from([
            'bookmark_public_ids' => [$someoneElses->public_id, $own->public_id],
        ])), 'bookmark_public_ids');
    });
});

describe('Bookmark clean-up', function (): void {
    it('removes bookmarks of a deleted container', function (): void {
        $fixture = stackFixture();
        $result = bookmark($fixture['admin'], $fixture['container']);

        app(DeleteContainer::class)->handle($fixture['container']);

        expect(Bookmark::query()->where('public_id', $result->public_id)->exists())->toBeFalse();
    });

    it('removes bookmarks of a deleted sprint series', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
        $fixture = sprintSeriesFixture();
        ['series' => $series] = bookmarkableSprintSeries($fixture);
        $result = bookmark($fixture['member'], $series);

        app(DeleteSprintSeries::class)->handle($series);

        expect(Bookmark::query()->where('public_id', $result->public_id)->exists())->toBeFalse();
    });

    it('removes the leaver\'s bookmark of a chat and keeps the others\'', function (): void {
        $fixture = agentTaskFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $chat = Conversation::factory()->chat($fixture['user'], $colleague, $fixture['agent']->user)->create();
        $leavers = bookmark($fixture['user'], $chat);
        $colleagues = bookmark($colleague, $chat);

        app(LeaveChat::class)->handle($fixture['user'], $chat);

        expect(Bookmark::query()->where('public_id', $leavers->public_id)->exists())->toBeFalse();
        expect(Bookmark::query()->where('public_id', $colleagues->public_id)->exists())->toBeTrue();
    });
});
