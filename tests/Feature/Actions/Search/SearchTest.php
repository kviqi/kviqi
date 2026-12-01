<?php

use App\Actions\Search\Data\SearchHitData;
use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Data\SearchResultsData;
use App\Actions\Search\Data\SearchTasksQueryData;
use App\Actions\Search\Search;
use App\Enums\SearchHitType;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Spatie\LaravelData\DataCollection;

/**
 * @return array{
 *     stack: Stack,
 *     admin: User,
 *     member: User,
 *     set: StatusSet,
 *     open: Status,
 *     container: Container,
 *     task: Task
 * }
 */
function searchableStackFixture(): array
{
    $stack = Stack::factory()->create();
    $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    $container = Container::factory()->create([
        'stack_id' => $stack->id,
        'status_set_id' => $set->id,
    ]);
    $container->users()->attach($member);
    $task = Task::factory()->create([
        'container_id' => $container->id,
        'status_id' => $open->id,
    ]);

    return compact('stack', 'admin', 'member', 'set', 'open', 'container', 'task');
}

/**
 * @param  DataCollection<int, SearchHitData>|iterable<int, SearchHitData|array<string, mixed>>  $hits
 * @return list<string>
 */
function searchHitPublicIds(iterable $hits): array
{
    $ids = [];

    foreach ($hits as $hit) {
        $ids[] = $hit instanceof SearchHitData
            ? $hit->public_id
            : (string) $hit['public_id'];
    }

    return $ids;
}

/**
 * @param  DataCollection<int, SearchHitData>|iterable<int, SearchHitData|array<string, mixed>>  $hits
 */
function findSearchHit(iterable $hits, string $publicId): ?SearchHitData
{
    foreach ($hits as $hit) {
        $hit = $hit instanceof SearchHitData ? $hit : SearchHitData::from($hit);

        if ($hit->public_id === $publicId) {
            return $hit;
        }
    }

    return null;
}

describe('Search action', function (): void {
    beforeEach(function (): void {
        // phpunit.xml sets SCOUT_DRIVER=collection; force it so a stale config cache
        // cannot switch tests onto the database/FTS engine (unsupported on SQLite).
        config(['scout.driver' => 'collection']);
    });

    it('returns empty groups when q trimmed length is under 3', function (?string $q): void {
        $fixture = searchableStackFixture();

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $q]),
        );

        expect($result)->toBeInstanceOf(SearchResultsData::class);
        expect($result->tasks)->toHaveCount(0);
        expect($result->containers)->toHaveCount(0);
        expect($result->comments)->toHaveCount(0);
        expect($result->todos)->toHaveCount(0);
    })->with([
        'empty' => [''],
        'one char' => ['a'],
        'two chars' => ['ab'],
        'padded two chars' => ['  ab  '],
        'null treated as empty' => [null],
    ]);

    it('finds notice board notes only on projects the user can see', function (): void {
        $token = 'note'.uniqid();
        $fixture = searchableStackFixture();
        $seen = ProjectNote::factory()->for($fixture['container'])->create(['body' => "{$token} the CMS docs"]);
        $hidden = Container::factory()->project()->create(['stack_id' => $fixture['stack']->id, 'visibility' => 'invited']);
        $unseen = ProjectNote::factory()->for($hidden)->create(['body' => "{$token} salaries"]);

        $notes = app(Search::class)->handle($fixture['member'], SearchQueryData::from(['q' => $token]))->notes;

        expect(searchHitPublicIds($notes))->toBe([$seen->public_id])
            ->and(findSearchHit($notes, $seen->public_id)?->type)->toBe(SearchHitType::Note)
            ->and(findSearchHit($notes, $seen->public_id)?->container_public_id)->toBe($fixture['container']->public_id)
            ->and($unseen->exists)->toBeTrue();
    });

    it('returns matching tasks, containers, comments, and todos for q length >= 3', function (): void {
        $token = 'srch'.uniqid();
        $fixture = searchableStackFixture();

        $fixture['container']->update([
            'name' => "{$token} Container Name",
            'description' => "{$token} container description",
        ]);
        $fixture['task']->update([
            'title' => "{$token} Task Title",
            'description' => "{$token} task description",
        ]);

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} comment body about the work",
        ]);

        $todo = Todo::factory()->create([
            'user_id' => $fixture['admin']->id,
            'title' => "{$token} Todo Title",
            'description' => "{$token} todo description",
        ]);

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        expect(searchHitPublicIds($result->tasks))->toContain($fixture['task']->public_id);
        expect(searchHitPublicIds($result->containers))->toContain($fixture['container']->public_id);
        expect(searchHitPublicIds($result->comments))->toContain($comment->public_id);
        expect(searchHitPublicIds($result->todos))->toContain($todo->public_id);

        expect(findSearchHit($result->tasks, $fixture['task']->public_id)?->type)->toBe(SearchHitType::Task);
        expect(findSearchHit($result->containers, $fixture['container']->public_id)?->type)->toBe(SearchHitType::Container);
        expect(findSearchHit($result->comments, $comment->public_id)?->type)->toBe(SearchHitType::Comment);
        expect(findSearchHit($result->todos, $todo->public_id)?->type)->toBe(SearchHitType::Todo);
    });

    it('does not leak tasks, containers, or comments across stacks', function (): void {
        $token = 'xstk'.uniqid();

        $stackA = searchableStackFixture();
        $stackB = searchableStackFixture();

        $stackB['container']->update(['name' => "{$token} Foreign Container"]);
        $stackB['task']->update(['title' => "{$token} Foreign Task"]);
        $commentB = TaskComment::factory()->create([
            'task_id' => $stackB['task']->id,
            'user_id' => $stackB['admin']->id,
            'body' => "{$token} foreign comment body",
        ]);

        $stackA['container']->update(['name' => "{$token} Local Container"]);
        $stackA['task']->update(['title' => "{$token} Local Task"]);
        $commentA = TaskComment::factory()->create([
            'task_id' => $stackA['task']->id,
            'user_id' => $stackA['admin']->id,
            'body' => "{$token} local comment body",
        ]);

        $result = app(Search::class)->handle(
            $stackA['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        expect(searchHitPublicIds($result->tasks))->toContain($stackA['task']->public_id);
        expect(searchHitPublicIds($result->tasks))->not->toContain($stackB['task']->public_id);

        expect(searchHitPublicIds($result->containers))->toContain($stackA['container']->public_id);
        expect(searchHitPublicIds($result->containers))->not->toContain($stackB['container']->public_id);

        expect(searchHitPublicIds($result->comments))->toContain($commentA->public_id);
        expect(searchHitPublicIds($result->comments))->not->toContain($commentB->public_id);
    });

    it('hides containers and tasks from non-admin members without membership', function (): void {
        $token = 'memb'.uniqid();
        $fixture = searchableStackFixture();

        $visibleContainer = $fixture['container'];
        $visibleContainer->update(['name' => "{$token} Visible Container"]);
        $fixture['task']->update(['title' => "{$token} Visible Task"]);

        $hiddenContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'name' => "{$token} Hidden Container",
        ]);
        $hiddenTask = Task::factory()->create([
            'container_id' => $hiddenContainer->id,
            'status_id' => $fixture['open']->id,
            'title' => "{$token} Hidden Task",
        ]);
        $hiddenComment = TaskComment::factory()->create([
            'task_id' => $hiddenTask->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} hidden comment body",
        ]);

        $result = app(Search::class)->handle(
            $fixture['member'],
            SearchQueryData::from(['q' => $token]),
        );

        expect(searchHitPublicIds($result->containers))->toContain($visibleContainer->public_id);
        expect(searchHitPublicIds($result->containers))->not->toContain($hiddenContainer->public_id);

        expect(searchHitPublicIds($result->tasks))->toContain($fixture['task']->public_id);
        expect(searchHitPublicIds($result->tasks))->not->toContain($hiddenTask->public_id);

        expect(searchHitPublicIds($result->comments))->not->toContain($hiddenComment->public_id);
    });

    it('excludes soft-deleted tasks, containers, and comments', function (): void {
        $token = 'sftd'.uniqid();
        $fixture = searchableStackFixture();

        $fixture['container']->update(['name' => "{$token} Live Container"]);
        $fixture['task']->update(['title' => "{$token} Live Task"]);
        $liveComment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} live comment body",
        ]);

        $deletedContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'name' => "{$token} Deleted Container",
        ]);
        $deletedTask = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
            'title' => "{$token} Deleted Task",
        ]);
        $deletedComment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} deleted comment body",
        ]);

        $deletedContainer->delete();
        $deletedTask->delete();
        $deletedComment->delete();

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        expect(searchHitPublicIds($result->containers))->toContain($fixture['container']->public_id);
        expect(searchHitPublicIds($result->containers))->not->toContain($deletedContainer->public_id);

        expect(searchHitPublicIds($result->tasks))->toContain($fixture['task']->public_id);
        expect(searchHitPublicIds($result->tasks))->not->toContain($deletedTask->public_id);

        expect(searchHitPublicIds($result->comments))->toContain($liveComment->public_id);
        expect(searchHitPublicIds($result->comments))->not->toContain($deletedComment->public_id);
    });

    it('only returns the authenticated user todos and includes completed ones', function (): void {
        $token = 'todo'.uniqid();
        $fixture = searchableStackFixture();
        $otherUser = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $ownOpen = Todo::factory()->create([
            'user_id' => $fixture['member']->id,
            'title' => "{$token} Own Open Todo",
        ]);
        $ownCompleted = Todo::factory()->completed()->create([
            'user_id' => $fixture['member']->id,
            'title' => "{$token} Own Done Todo",
        ]);
        $otherTodo = Todo::factory()->create([
            'user_id' => $otherUser->id,
            'title' => "{$token} Other User Todo",
        ]);

        $result = app(Search::class)->handle(
            $fixture['member'],
            SearchQueryData::from(['q' => $token]),
        );

        $publicIds = searchHitPublicIds($result->todos);

        expect($publicIds)->toContain($ownOpen->public_id);
        expect($publicIds)->toContain($ownCompleted->public_id);
        expect($publicIds)->not->toContain($otherTodo->public_id);

        $completedHit = findSearchHit($result->todos, $ownCompleted->public_id);
        expect($completedHit)->toBeInstanceOf(SearchHitData::class);
        expect($completedHit->is_completed)->toBeTrue();

        $openHit = findSearchHit($result->todos, $ownOpen->public_id);
        expect($openHit)->toBeInstanceOf(SearchHitData::class);
        expect($openHit->is_completed)->toBeFalse();
    });

    it('includes task_public_id and main container_public_id on comment hits', function (): void {
        $token = 'cmt'.uniqid();
        $fixture = searchableStackFixture();

        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} navigable comment body",
        ]);

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        $hit = findSearchHit($result->comments, $comment->public_id);

        expect($hit)->toBeInstanceOf(SearchHitData::class);
        expect($hit->task_public_id)->toBe($fixture['task']->public_id);
        expect($hit->container_public_id)->toBe($fixture['container']->public_id);
    });

    it('names only containers the member can see on task, comment and todo hits', function (): void {
        $token = 'hide'.uniqid();
        $fixture = hiddenMainContainerFixture();
        $fixture['task']->update(['title' => "{$token} placed task"]);
        $comment = TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['member']->id,
            'body' => "{$token} comment on the placed task",
        ]);
        $todo = Todo::factory()->create([
            'user_id' => $fixture['member']->id,
            'task_id' => $fixture['task']->id,
            'title' => "{$token} follow the placed task",
        ]);

        $result = app(Search::class)->handle($fixture['member'], SearchQueryData::from(['q' => $token]));

        $taskHit = findSearchHit($result->tasks, $fixture['task']->public_id);
        expect($taskHit->container_public_id)->toBe($fixture['visible']->public_id);
        expect($taskHit->subtitle)->toBe($fixture['visible']->name);
        expect(findSearchHit($result->comments, $comment->public_id)->container_public_id)->toBe($fixture['visible']->public_id);
        expect(findSearchHit($result->todos, $todo->public_id)->container_public_id)->toBe($fixture['visible']->public_id);
    });

    it('limits each result group to 8 hits', function (): void {
        $token = 'lim8'.uniqid();
        $fixture = searchableStackFixture();

        foreach (range(1, 9) as $i) {
            Task::factory()->create([
                'container_id' => $fixture['container']->id,
                'status_id' => $fixture['open']->id,
                'title' => "{$token} Task Number {$i}",
            ]);
            Container::factory()->create([
                'stack_id' => $fixture['stack']->id,
                'status_set_id' => $fixture['set']->id,
                'name' => "{$token} Container Number {$i}",
            ]);
            TaskComment::factory()->create([
                'task_id' => $fixture['task']->id,
                'user_id' => $fixture['admin']->id,
                'body' => "{$token} Comment Number {$i} with enough text",
            ]);
            Todo::factory()->create([
                'user_id' => $fixture['admin']->id,
                'title' => "{$token} Todo Number {$i}",
            ]);
        }

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        expect($result->tasks)->toHaveCount(8);
        expect($result->containers)->toHaveCount(8);
        expect($result->comments)->toHaveCount(8);
        expect($result->todos)->toHaveCount(8);
    });

    it('exposes only opaque public ids on search hits', function (): void {
        $token = 'ids'.uniqid();
        $fixture = searchableStackFixture();

        $fixture['container']->update(['name' => "{$token} Container"]);
        $fixture['task']->update(['title' => "{$token} Task"]);
        TaskComment::factory()->create([
            'task_id' => $fixture['task']->id,
            'user_id' => $fixture['admin']->id,
            'body' => "{$token} comment for payload check",
        ]);
        Todo::factory()->create([
            'user_id' => $fixture['admin']->id,
            'title' => "{$token} Todo",
        ]);

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        $forbiddenKeys = ['id', 'task_id', 'container_id', 'user_id', 'stack_id', 'status_id'];

        foreach ([$result->tasks, $result->containers, $result->comments, $result->todos] as $group) {
            expect($group->count())->toBeGreaterThan(0);

            foreach ($group as $hit) {
                $hit = $hit instanceof SearchHitData ? $hit : SearchHitData::from($hit);
                expect($hit)->toBeInstanceOf(SearchHitData::class);
                $payload = $hit->toArray();

                foreach ($forbiddenKeys as $key) {
                    expect($payload)->not->toHaveKey($key);
                }

                expect($payload)->toHaveKeys([
                    'type',
                    'public_id',
                    'title',
                    'subtitle',
                    'task_public_id',
                    'container_public_id',
                    'is_completed',
                    'snippet',
                ]);
                expect($payload['public_id'])->toBeString()->not->toBeEmpty();
            }
        }
    });

    it('finds tasks by title when description is null', function (): void {
        $token = 'nuld'.uniqid();
        $fixture = searchableStackFixture();

        $fixture['task']->update([
            'title' => "{$token} Nullable Desc Task",
            'description' => null,
        ]);

        $result = app(Search::class)->handle(
            $fixture['admin'],
            SearchQueryData::from(['q' => $token]),
        );

        expect(searchHitPublicIds($result->tasks))->toContain($fixture['task']->public_id);
    });
});

describe('Search tasks action', function (): void {
    beforeEach(function (): void {
        config(['scout.driver' => 'collection']);
    });

    it('finds only tasks, inside the container given', function (): void {
        $token = 'tsks'.uniqid();
        $fixture = searchableStackFixture();
        $fixture['task']->update(['title' => "{$token} In scope"]);
        $elsewhere = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $outside = Task::factory()->create(['container_id' => $elsewhere->id, 'status_id' => $fixture['open']->id, 'title' => "{$token} Out of scope"]);

        $within = app(Search::class)->tasks($fixture['admin'], SearchTasksQueryData::from(['q' => $token, 'container' => $fixture['container']->public_id]));
        $anywhere = app(Search::class)->tasks($fixture['admin'], SearchTasksQueryData::from(['q' => $token]));

        expect(searchHitPublicIds($within))->toBe([$fixture['task']->public_id]);
        expect(searchHitPublicIds($anywhere))->toContain($fixture['task']->public_id, $outside->public_id);
    });

    it('finds nothing in a container the user can\'t see, or for a short query', function (): void {
        $token = 'tsku'.uniqid();
        $fixture = searchableStackFixture();
        $fixture['task']->update(['title' => "{$token} Hidden"]);
        $other = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->update(['visibility' => 'invited']);

        expect(app(Search::class)->tasks($other, SearchTasksQueryData::from(['q' => $token, 'container' => $fixture['container']->public_id])))->toHaveCount(0);
        expect(app(Search::class)->tasks($fixture['admin'], SearchTasksQueryData::from(['q' => 'ab', 'container' => $fixture['container']->public_id])))->toHaveCount(0);
    });
});
