<?php

use App\Actions\GitHub\ClearGitHubToken;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\ListGitHubRepositories;
use App\Actions\GitHub\SetGitHubToken;
use App\Models\Stack;
use App\Models\StackGitHubSetting;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function gitHubRepositoryRow(string $fullName, array $overrides = []): array
{
    return [
        'full_name' => $fullName,
        'default_branch' => 'main',
        'private' => false,
        'archived' => false,
        ...$overrides,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function gitHubRepositoryPage(int $count, string $prefix): array
{
    return array_map(fn (int $index): array => gitHubRepositoryRow("acme/{$prefix}-{$index}"), range(1, $count));
}

function gitHubRepositoryRequestCount(): int
{
    return Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/user/repos'))->count();
}

/**
 * @return array{stack: Stack, admin: User, member: User}
 */
function stackWithGitHubToken(): array
{
    $fixture = stackFixture();
    StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);

    return $fixture;
}

describe('ListGitHubRepositories action', function (): void {
    it('returns nothing without calling GitHub when the stack has no token', function (): void {
        $fixture = stackFixture();

        expect(app(ListGitHubRepositories::class)->handle($fixture['admin']))->toBe([]);

        Http::assertNothingSent();
    });

    it('returns nothing and caches nothing when GitHub fails', function (int $status): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response(['message' => 'nope'], $status)]);

        expect(app(ListGitHubRepositories::class)->handle($fixture['admin']))->toBe([])
            ->and(app(ListGitHubRepositories::class)->handle($fixture['admin']))->toBe([]);

        expect(gitHubRepositoryRequestCount())->toBe(2);
    })->with(['refused' => 401, 'broken' => 500]);

    it('drops archived and incomplete repositories, maps private and sorts by name', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response([
            gitHubRepositoryRow('acme/zeta'),
            gitHubRepositoryRow('acme/Beta', ['private' => true, 'default_branch' => 'develop']),
            gitHubRepositoryRow('acme/old', ['archived' => true]),
            gitHubRepositoryRow('acme/no-branch', ['default_branch' => null]),
            ['default_branch' => 'main', 'private' => false],
            gitHubRepositoryRow('acme/alpha'),
        ])]);

        $repositories = app(ListGitHubRepositories::class)->handle($fixture['member']);

        expect(array_map(fn ($repository): array => $repository->toArray(), $repositories))->toBe([
            ['name' => 'acme/alpha', 'default_branch' => 'main', 'private' => false],
            ['name' => 'acme/Beta', 'default_branch' => 'develop', 'private' => true],
            ['name' => 'acme/zeta', 'default_branch' => 'main', 'private' => false],
        ]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/user/repos')
            && $request['per_page'] == ListGitHubRepositories::PER_PAGE
            && $request['page'] == 1
            && $request->hasHeader('Authorization', 'Bearer github_pat_test_token'));
    });

    it('reads the other pages only after a full first page', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => fn (Request $request) => Http::response(match ((int) $request['page']) {
            1 => gitHubRepositoryPage(ListGitHubRepositories::PER_PAGE, 'first'),
            2 => gitHubRepositoryPage(5, 'second'),
            default => [],
        })]);

        $repositories = app(ListGitHubRepositories::class)->handle($fixture['admin']);

        expect($repositories)->toHaveCount(ListGitHubRepositories::PER_PAGE + 5)
            ->and(gitHubRepositoryRequestCount())->toBe(ListGitHubRepositories::MAX_PAGES);
    });

    it('reads only the first page when it is not full', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response(gitHubRepositoryPage(5, 'only'))]);

        expect(app(ListGitHubRepositories::class)->handle($fixture['admin']))->toHaveCount(5)
            ->and(gitHubRepositoryRequestCount())->toBe(1);
    });

    it('stops after the last page it is allowed to read', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => fn (Request $request) => Http::response(
            gitHubRepositoryPage(ListGitHubRepositories::PER_PAGE, 'page-'.$request['page']),
        )]);

        $repositories = app(ListGitHubRepositories::class)->handle($fixture['admin']);

        expect($repositories)->toHaveCount(ListGitHubRepositories::PER_PAGE * ListGitHubRepositories::MAX_PAGES)
            ->and(gitHubRepositoryRequestCount())->toBe(ListGitHubRepositories::MAX_PAGES);
    });

    it('answers a second call from the cache', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response([gitHubRepositoryRow('acme/app')])]);

        app(ListGitHubRepositories::class)->handle($fixture['admin']);
        $cached = app(ListGitHubRepositories::class)->handle($fixture['member']);

        expect($cached)->toHaveCount(1)
            ->and($cached[0]->name)->toBe('acme/app')
            ->and(gitHubRepositoryRequestCount())->toBe(1);
    });

    it('asks GitHub again once the cache has expired', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response([gitHubRepositoryRow('acme/app')])]);
        $this->freezeSecond();

        app(ListGitHubRepositories::class)->handle($fixture['admin']);
        $this->travel(ListGitHubRepositories::CACHE_SECONDS + 1)->seconds();
        app(ListGitHubRepositories::class)->handle($fixture['admin']);

        expect(gitHubRepositoryRequestCount())->toBe(2);
    });

    it('does not share the cache between stacks', function (): void {
        $fixture = stackWithGitHubToken();
        $other = stackFixture();
        Http::fake(['api.github.com/user/repos*' => Http::response([gitHubRepositoryRow('acme/app')])]);

        app(ListGitHubRepositories::class)->handle($fixture['admin']);

        expect(app(ListGitHubRepositories::class)->handle($other['admin']))->toBe([]);
    });

    it('forgets the cache when a new token is saved', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake([
            'api.github.com/user/repos*' => Http::response([gitHubRepositoryRow('acme/app')]),
            'api.github.com/user' => Http::response(['login' => 'hubot']),
        ]);

        app(ListGitHubRepositories::class)->handle($fixture['admin']);
        app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_new']));
        app(ListGitHubRepositories::class)->handle($fixture['admin']);

        expect(gitHubRepositoryRequestCount())->toBe(2);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/user/repos')
            && $request->hasHeader('Authorization', 'Bearer github_pat_new'));
    });

    it('forgets the cache when the token is cleared', function (): void {
        $fixture = stackWithGitHubToken();
        Http::fake(['api.github.com/user/repos*' => Http::response([gitHubRepositoryRow('acme/app')])]);

        app(ListGitHubRepositories::class)->handle($fixture['admin']);
        app(ClearGitHubToken::class)->handle($fixture['admin']);

        expect(app(ListGitHubRepositories::class)->handle($fixture['admin']))->toBe([]);
    });
});
