<?php

use App\Actions\GitHub\CompleteGitHubAppSetup;
use App\Actions\GitHub\Data\StartGitHubAppSetupData;
use App\Actions\GitHub\DisconnectGitHubApp;
use App\Actions\GitHub\GetGitHubApp;
use App\Actions\GitHub\StartGitHubAppSetup;
use App\Models\StackGitHubApp;
use App\Models\User;
use Database\Factories\StackGitHubAppFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

/**
 * Start the setup for the admin and return the `state` GitHub would send back.
 */
function startedGitHubAppState(User $admin): string
{
    $manifest = app(StartGitHubAppSetup::class)->handle($admin, StartGitHubAppSetupData::from(['name' => 'kviqi agent']));
    parse_str((string) parse_url($manifest->url, PHP_URL_QUERY), $query);

    return $query['state'];
}

function fakeGitHubAppConversion(): void
{
    Http::fake([
        'api.github.com/app-manifests/the-code/conversions' => Http::response([
            'id' => 123456,
            'slug' => 'kviqi-agent',
            'name' => 'kviqi agent',
            'owner' => ['login' => 'acme'],
            'html_url' => 'https://github.com/apps/kviqi-agent',
            'client_id' => 'Iv1.abc',
            'client_secret' => 'client-secret',
            'webhook_secret' => null,
            'pem' => StackGitHubAppFactory::privateKey(),
        ], 201),
        'api.github.com/users/kviqi-agent%5Bbot%5D' => Http::response(['id' => 987654]),
    ]);
}

describe('StartGitHubAppSetup action', function (): void {
    it('makes a private app manifest with only the permissions runs use and no webhooks', function (): void {
        $fixture = stackFixture();

        $result = app(StartGitHubAppSetup::class)->handle($fixture['admin'], StartGitHubAppSetupData::from(['name' => 'kviqi agent']));
        $manifest = json_decode($result->manifest, true);

        expect($result->url)->toStartWith('https://github.com/settings/apps/new?state=')
            ->and($manifest['name'])->toBe('kviqi agent')
            ->and($manifest['public'])->toBeFalse()
            ->and($manifest['hook_attributes']['active'])->toBeFalse()
            ->and($manifest['redirect_url'])->toBe(route('github-settings.app.callback'))
            ->and($manifest['default_permissions'])->toBe(['contents' => 'write', 'pull_requests' => 'write', 'metadata' => 'read']);
    });

    it('makes the app on an organization when one is given', function (): void {
        $fixture = stackFixture();

        $result = app(StartGitHubAppSetup::class)->handle($fixture['admin'], StartGitHubAppSetupData::from(['name' => 'kviqi agent', 'organization' => 'acme']));

        expect($result->url)->toStartWith('https://github.com/organizations/acme/settings/apps/new?state=');
    });

    it('refuses an organization name GitHub would not allow, and a name that is too long', function (array $input, string $field): void {
        expect(fn () => StartGitHubAppSetupData::validateAndCreate($input))
            ->toThrow(fn (ValidationException $invalid) => expect($invalid->errors())->toHaveKey($field));
    })->with([
        'path in the organization' => [['name' => 'kviqi agent', 'organization' => 'acme/../evil'], 'organization'],
        'long name' => [['name' => str_repeat('a', 35)], 'name'],
    ]);
});

describe('CompleteGitHubAppSetup action', function (): void {
    it('swaps the code for the app and keeps its key encrypted, with the bot user', function (): void {
        $fixture = stackFixture();
        $state = startedGitHubAppState($fixture['admin']);
        fakeGitHubAppConversion();

        $app = app(CompleteGitHubAppSetup::class)->handle($fixture['admin'], 'the-code', $state);

        expect($app->stack_id)->toBe($fixture['stack']->id)
            ->and($app->app_id)->toBe(123456)
            ->and($app->slug)->toBe('kviqi-agent')
            ->and($app->owner_login)->toBe('acme')
            ->and($app->botName())->toBe('kviqi-agent[bot]')
            ->and($app->botEmail())->toBe('987654+kviqi-agent[bot]@users.noreply.github.com');

        $raw = DB::table('stack_github_apps')->where('stack_id', $fixture['stack']->id)->value('private_key');
        expect($raw)->not->toContain('PRIVATE KEY')
            ->and(Crypt::decryptString($raw))->toBe(StackGitHubAppFactory::privateKey());

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.github.com/app-manifests/the-code/conversions'
            && $request->method() === 'POST' && ! $request->hasHeader('Authorization'));
    });

    it('replaces the stack\'s app instead of adding a second one', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id]);
        $state = startedGitHubAppState($fixture['admin']);
        fakeGitHubAppConversion();

        app(CompleteGitHubAppSetup::class)->handle($fixture['admin'], 'the-code', $state);

        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->sole()->slug)->toBe('kviqi-agent');
    });

    it('refuses a state another admin started, and one that was already used', function (): void {
        $fixture = stackFixture();
        $otherAdmin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
        $state = startedGitHubAppState($fixture['admin']);
        fakeGitHubAppConversion();

        expect(fn () => app(CompleteGitHubAppSetup::class)->handle($otherAdmin, 'the-code', $state))
            ->toThrow(ValidationException::class);
        expect(fn () => app(CompleteGitHubAppSetup::class)->handle($fixture['admin'], 'the-code', $state))
            ->toThrow(ValidationException::class);
        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
        Http::assertNothingSent();
    });

    it('refuses an unknown state', function (): void {
        $fixture = stackFixture();

        expect(fn () => app(CompleteGitHubAppSetup::class)->handle($fixture['admin'], 'the-code', 'made-up'))
            ->toThrow(ValidationException::class);
    });

    it('stores nothing when GitHub does not send the app back', function (): void {
        $fixture = stackFixture();
        $state = startedGitHubAppState($fixture['admin']);
        Http::fake(['api.github.com/app-manifests/*' => Http::response(['message' => 'Not Found'], 404)]);

        expect(fn () => app(CompleteGitHubAppSetup::class)->handle($fixture['admin'], 'the-code', $state))
            ->toThrow(ValidationException::class);
        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });
});

describe('GetGitHubApp action', function (): void {
    it('shows the app and the accounts it is installed on, signed as the app, without its key', function (): void {
        $fixture = stackFixture();
        $app = StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id, 'slug' => 'kviqi-agent']);
        Http::fake(['api.github.com/app/installations*' => Http::response([
            ['account' => ['login' => 'acme'], 'repository_selection' => 'selected', 'html_url' => 'https://github.com/organizations/acme/settings/installations/1'],
        ])]);

        $result = app(GetGitHubApp::class)->handle($fixture['admin']);

        expect($result->bot_name)->toBe('kviqi-agent[bot]')
            ->and($result->install_url)->toBe('https://github.com/apps/kviqi-agent/installations/new')
            ->and($result->installations)->toHaveCount(1)
            ->and($result->installations[0]->account)->toBe('acme')
            ->and($result->key_unreadable)->toBeFalse()
            ->and(json_encode($result))->not->toContain('PRIVATE KEY');

        Http::assertSent(function (Request $request) use ($app): bool {
            [$header, $payload, $signature] = explode('.', str_replace('Bearer ', '', $request->header('Authorization')[0]));
            $claims = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
            $publicKey = openssl_pkey_get_details(openssl_pkey_get_private(StackGitHubAppFactory::privateKey()))['key'];
            $signed = openssl_verify("{$header}.{$payload}", base64_decode(strtr($signature, '-_', '+/')), $publicKey, OPENSSL_ALGO_SHA256);

            return $signed === 1 && $claims['iss'] === (string) $app->app_id && $claims['exp'] - $claims['iat'] <= 600;
        });
    });

    it('still shows the app when GitHub cannot be asked', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.github.com/*' => Http::response([], 500)]);

        expect(app(GetGitHubApp::class)->handle($fixture['admin'])->installations)->toBeNull();
    });

    it('is null for a stack without an app, and never shows another stack\'s', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create();

        expect(app(GetGitHubApp::class)->handle($fixture['admin']))->toBeNull();
    });
});

describe('DisconnectGitHubApp action', function (): void {
    it('forgets only this stack\'s app', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id]);
        $other = StackGitHubApp::factory()->create();

        app(DisconnectGitHubApp::class)->handle($fixture['admin']);

        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse()
            ->and($other->fresh())->not->toBeNull();
    });
});
