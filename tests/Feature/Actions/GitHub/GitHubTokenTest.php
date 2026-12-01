<?php

use App\Actions\GitHub\ClearGitHubToken;
use App\Actions\GitHub\Data\GitHubSettingsData;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\GetGitHubSettings;
use App\Actions\GitHub\SetGitHubToken;
use App\Models\StackGitHubSetting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

function storedGitHubTokenColumn(int $stackId): ?string
{
    return DB::table('stack_github_settings')->where('stack_id', $stackId)->value('token');
}

describe('SetGitHubToken action', function (): void {
    it('checks the token with GitHub and stores it encrypted with the login', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response(['login' => 'octocat'])]);
        $this->freezeSecond();

        $result = app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_secret']));

        expect($result->has_token)->toBeTrue()
            ->and($result->token_login)->toBe('octocat')
            ->and($result->token_verified_at)->toBe(now()->toIso8601String())
            ->and($result->toArray())->not->toHaveKey('token')
            ->and(json_encode($result))->not->toContain('github_pat_secret');

        $raw = storedGitHubTokenColumn($fixture['stack']->id);
        expect($raw)->not->toContain('github_pat_secret')
            ->and(Crypt::decryptString($raw))->toBe('github_pat_secret');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.github.com/user'
            && $request->hasHeader('Authorization', 'Bearer github_pat_secret'));
    });

    it('replaces the stack token instead of adding a second row', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.github.com/user' => Http::response(['login' => 'hubot'])]);

        app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_new']));

        $settings = StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->sole();
        expect($settings->token)->toBe('github_pat_new')
            ->and($settings->token_login)->toBe('hubot');
    });

    it('rejects a token GitHub does not accept and stores nothing', function (Closure $response): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => $response()]);

        expectValidationError(
            fn () => app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_bad'])),
            'token',
        );

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    })->with([
        'refused' => [fn () => Http::response(['message' => 'Bad credentials'], 401)],
        'unreachable' => [fn () => Http::failedConnection()],
        'answered without a login' => [fn () => Http::response(['id' => 1])],
    ]);

    it('keeps the earlier token when a new one is refused', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.github.com/user' => Http::response([], 401)]);

        expectValidationError(
            fn () => app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_bad'])),
            'token',
        );

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->value('token_login'))->toBe('octocat')
            ->and(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->first()->token)->toBe('github_pat_test_token');
    });

    it('rejects a blank token or one with spaces before calling GitHub', function (string $token): void {
        expectValidationError(fn () => UpdateGitHubTokenData::validate(['token' => $token]), 'token');

        Http::assertNothingSent();
    })->with(['blank' => '', 'with a space' => 'github pat']);
});

describe('ClearGitHubToken action', function (): void {
    it('removes the token and its login', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(ClearGitHubToken::class)->handle($fixture['admin']);

        expect($result->has_token)->toBeFalse()
            ->and($result->token_login)->toBeNull();

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('leaves another stack token alone', function (): void {
        $fixture = stackFixture();
        $other = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $other['stack']->id]);

        app(ClearGitHubToken::class)->handle($fixture['admin']);

        expect(StackGitHubSetting::query()->where('stack_id', $other['stack']->id)->first()->token)->toBe('github_pat_test_token');
    });
});

describe('GetGitHubSettings action', function (): void {
    it('reports whose token the stack has without the token', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(GetGitHubSettings::class)->handle($fixture['member']);

        expect($result->toArray())->toMatchArray(['has_token' => true, 'token_login' => 'octocat'])
            ->not->toHaveKey('token')
            ->and(json_encode($result))->not->toContain('github_pat_test_token');
    });

    it('reports no token for a stack without settings', function (): void {
        $fixture = stackFixture();

        expect(app(GetGitHubSettings::class)->handle($fixture['admin'])->has_token)->toBeFalse();
    });
});

describe('an unreadable stored token', function (): void {
    it('counts as no token and is reported as unreadable', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);

        $settings = StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->sole();
        $result = app(GetGitHubSettings::class)->handle($fixture['admin']);

        expect($settings->token)->toBeNull()
            ->and($settings->isTokenUnreadable())->toBeTrue()
            ->and($result->has_token)->toBeFalse()
            ->and($result->token_unreadable)->toBeTrue();
    });

    it('is not reported for a readable token or no token', function (): void {
        $withToken = StackGitHubSetting::factory()->withToken()->create();
        $withoutToken = StackGitHubSetting::factory()->create();

        expect($withToken->isTokenUnreadable())->toBeFalse()
            ->and($withToken->token)->toBe('github_pat_test_token')
            ->and($withoutToken->isTokenUnreadable())->toBeFalse()
            ->and(GitHubSettingsData::fromModel($withoutToken)->token_unreadable)->toBeFalse();
    });

    it('can be cleared', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);

        $result = app(ClearGitHubToken::class)->handle($fixture['admin']);

        expect($result->token_unreadable)->toBeFalse()
            ->and(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('is replaced by saving a new token', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);
        Http::fake(['api.github.com/user' => Http::response(['login' => 'octocat'])]);

        $result = app(SetGitHubToken::class)->handle($fixture['admin'], UpdateGitHubTokenData::from(['token' => 'github_pat_new']));

        expect($result->has_token)->toBeTrue()
            ->and($result->token_unreadable)->toBeFalse();
    });
});
