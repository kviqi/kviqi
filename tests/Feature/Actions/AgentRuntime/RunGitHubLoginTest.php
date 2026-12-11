<?php

use App\Actions\AgentRuntime\Helpers\IssueRunGitHubLogin;
use App\Actions\AgentRuntime\RefreshRunGitHubLogin;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\RuntimeKind;
use App\Models\AiRepository;
use App\Models\AiRunAttempt;
use App\Models\AiRunEvent;
use App\Models\AiRuntime;
use App\Models\StackGitHubApp;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

/**
 * A run on acme/web queued for a shared machine, in a stack with a kviqi GitHub App.
 *
 * @return array<string, mixed>
 */
function sharedRepositoryRunFixture(): array
{
    $fixture = runtimeSyncFixture();
    $fixture['runtime']->update(['is_shared' => true]);
    $fixture['owner']->update(['name' => 'Mia']);
    $fixture['repository'] = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);
    $fixture['run']->update([
        'repository_id' => $fixture['repository']->id,
        'context_snapshot' => ['repository' => ['name' => 'acme/web', 'clone_url' => 'https://github.com/acme/web.git']],
    ]);
    $fixture['app'] = StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id, 'slug' => 'kviqi-agent', 'bot_user_id' => 42]);

    return $fixture;
}

function fakeRepositoryInstallation(): void
{
    Http::fake([
        'api.github.com/repos/acme/web/installation' => Http::response(['id' => 7]),
        'api.github.com/app/installations/7/access_tokens' => Http::response(['token' => 'ghs_run_token'], 201),
    ]);
}

describe('A shared agent\'s GitHub login when a run is claimed', function (): void {
    it('gives a shared machine\'s run an installation token for its repository only, as the app\'s bot', function (): void {
        $fixture = sharedRepositoryRunFixture();
        fakeRepositoryInstallation();

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        expect($claim->github->token)->toBe('ghs_run_token')
            ->and($claim->github->name)->toBe('kviqi-agent[bot]')
            ->and($claim->github->email)->toBe('42+kviqi-agent[bot]@users.noreply.github.com')
            ->and($claim->github->requested_by)->toBe('Mia');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.github.com/app/installations/7/access_tokens'
            && $request['repositories'] === ['web']
            && $request['permissions'] === ['contents' => 'write', 'pull_requests' => 'write', 'metadata' => 'read']);
    });

    it('leaves a personal machine\'s run on the machine\'s own login', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['runtime']->update(['is_shared' => false]);

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        expect($claim->github)->toBeNull();
        Http::assertNothingSent();
    });

    it('leaves a shared machine on its own login while the stack has no app', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['app']->delete();

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        expect($claim->github)->toBeNull();
    });

    it('leaves a run on a repository outside github.com on the machine\'s login', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['run']->update(['context_snapshot' => ['repository' => ['clone_url' => 'https://gitlab.com/acme/web.git']]]);

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        expect($claim->github)->toBeNull();
        Http::assertNothingSent();
    });

    it('fails the run, saying how to fix it, when the app is not installed on the repository', function (): void {
        $fixture = sharedRepositoryRunFixture();
        Http::fake(['api.github.com/repos/acme/web/installation' => Http::response(['message' => 'Not Found'], 404)]);

        $result = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']));

        expect($result->claims)->toBe([])
            ->and($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Failed)
            ->and($fixture['run']->fresh()->error_code)->toBe('github_app_unavailable');

        $event = AiRunEvent::query()->where('run_id', $fixture['run']->id)->sole();
        expect($event->type)->toBe('run.failed')
            ->and($event->payload['message'])->toContain('acme/web')
            ->and($event->payload['message'])->toContain('https://github.com/apps/kviqi-agent/installations/new');
    });

    it('fails the run on a runtime too old to use the app, rather than push as the machine', function (): void {
        $fixture = sharedRepositoryRunFixture();

        $result = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.9.1']));

        expect($result->claims)->toBe([])
            ->and($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Failed);
        expect(AiRunEvent::query()->where('run_id', $fixture['run']->id)->sole()->payload['message'])->toContain('0.10.0');
        Http::assertNothingSent();
    });

    it('asks for the repository the run will clone, even after the repository was renamed', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['repository']->update(['name' => 'acme/website']);
        fakeRepositoryInstallation();

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        expect($claim->github->token)->toBe('ghs_run_token');
    });

    it('gives a planning run a read-only token', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['run']->update(['purpose' => AgentRunPurpose::Plan]);
        fakeRepositoryInstallation();

        app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']));

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/access_tokens')
            && $request['permissions'] === ['contents' => 'read', 'pull_requests' => 'read', 'metadata' => 'read']);
    });

    it('gives a code review run a token that can review but not push', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['run']->update(['agent_snapshot' => [...$fixture['run']->agent_snapshot, 'kind' => 'code_review']]);
        fakeRepositoryInstallation();

        app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']));

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/access_tokens')
            && $request['permissions'] === ['contents' => 'read', 'pull_requests' => 'write', 'metadata' => 'read']);
    });

    it('never gives a login to a runtime kviqi\'s server works for, such as Cursor Cloud', function (): void {
        $fixture = sharedRepositoryRunFixture();
        $fixture['runtime']->update(['kind' => RuntimeKind::CursorCloud]);

        expect(app(IssueRunGitHubLogin::class)->handle($fixture['runtime']->fresh(), $fixture['run']->fresh()))->toBeNull();
        Http::assertNothingSent();
    });
});

describe('A fresh GitHub login for a running run', function (): void {
    /**
     * @return array{0: array<string, mixed>, 1: string}
     */
    function claimedSharedRun(bool $uninstalledAfterClaim = false): array
    {
        $fixture = sharedRepositoryRunFixture();
        $fixture['runtime']->update(['daemon_version' => '0.10.0']);

        if ($uninstalledAfterClaim) {
            Http::fake([
                'api.github.com/repos/acme/web/installation' => Http::sequence()
                    ->push(['id' => 7])
                    ->push(['message' => 'Not Found'], 404),
                'api.github.com/app/installations/7/access_tokens' => Http::response(['token' => 'ghs_run_token'], 201),
            ]);
        } else {
            fakeRepositoryInstallation();
        }

        $claim = app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['daemon_version' => '0.10.0']))->claims[0];

        return [$fixture, $claim->attempt];
    }

    it('gives the runtime working on the run a new token for the same repository', function (): void {
        [$fixture, $attempt] = claimedSharedRun();

        $login = app(RefreshRunGitHubLogin::class)->handle($fixture['runtime']->fresh(), $attempt);

        expect($login->token)->toBe('ghs_run_token')
            ->and($login->name)->toBe('kviqi-agent[bot]');
        Http::assertSentCount(4);
    });

    it('refuses another machine', function (): void {
        [$fixture, $attempt] = claimedSharedRun();
        $otherRuntime = AiRuntime::factory()->create(['stack_id' => $fixture['stack']->id, 'is_shared' => true, 'daemon_version' => '0.10.0']);

        app(RefreshRunGitHubLogin::class)->handle($otherRuntime->fresh(), $attempt);
    })->throws(ValidationException::class, 'This run has ended or belongs to another machine.');

    it('refuses a run that has ended', function (): void {
        [$fixture, $attempt] = claimedSharedRun();
        AiRunAttempt::query()->where('public_id', $attempt)->update(['finished_at' => now()]);

        app(RefreshRunGitHubLogin::class)->handle($fixture['runtime']->fresh(), $attempt);
    })->throws(ValidationException::class, 'This run has ended or belongs to another machine.');

    it('fails rather than fall back once the stack\'s app is gone', function (): void {
        [$fixture, $attempt] = claimedSharedRun();
        $fixture['app']->delete();

        app(RefreshRunGitHubLogin::class)->handle($fixture['runtime']->fresh(), $attempt);
    })->throws(ValidationException::class, 'no longer has a kviqi GitHub App');

    it('fails when the app was uninstalled from the repository', function (): void {
        [$fixture, $attempt] = claimedSharedRun(uninstalledAfterClaim: true);

        app(RefreshRunGitHubLogin::class)->handle($fixture['runtime']->fresh(), $attempt);
    })->throws(ValidationException::class, 'is not installed on acme/web');
});
