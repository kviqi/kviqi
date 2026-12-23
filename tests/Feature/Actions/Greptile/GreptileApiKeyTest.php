<?php

use App\Actions\Greptile\ClearGreptileApiKey;
use App\Actions\Greptile\Data\SetGreptileMinimumScoreData;
use App\Actions\Greptile\Data\UpdateGreptileApiKeyData;
use App\Actions\Greptile\GetGreptileSettings;
use App\Actions\Greptile\SetGreptileApiKey;
use App\Actions\Greptile\SetGreptileMinimumScore;
use App\Models\StackGreptileSetting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

describe('SetGreptileApiKey action', function (): void {
    it('checks the key with Greptile and stores it encrypted', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.greptile.com/v1/whoami' => Http::response(['role' => 'ADMIN'])]);
        $this->freezeSecond();

        $result = app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_secret']));

        expect($result->has_api_key)->toBeTrue()
            ->and($result->api_key_verified_at)->toBe(now()->toIso8601String())
            ->and(json_encode($result))->not->toContain('greptile_secret');

        $raw = DB::table('stack_greptile_settings')->where('stack_id', $fixture['stack']->id)->value('api_key');
        expect($raw)->not->toContain('greptile_secret')
            ->and(Crypt::decryptString($raw))->toBe('greptile_secret');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.greptile.com/v1/whoami'
            && $request->hasHeader('Authorization', 'Bearer greptile_secret'));
    });

    it('replaces the stack key instead of adding a second row', function (): void {
        $fixture = stackFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.greptile.com/v1/whoami' => Http::response(['role' => 'ADMIN'])]);

        app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_new']));

        expect(StackGreptileSetting::query()->where('stack_id', $fixture['stack']->id)->sole()->api_key)->toBe('greptile_new');
    });

    it('rejects a key Greptile does not accept and keeps the earlier one', function (Closure $response): void {
        $fixture = stackFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.greptile.com/v1/whoami' => $response()]);

        expectValidationError(
            fn () => app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_bad'])),
            'api_key',
        );

        expect(StackGreptileSetting::query()->where('stack_id', $fixture['stack']->id)->sole()->api_key)->toBe('greptile_test_key');
    })->with([
        'refused' => [fn () => Http::response(['title' => 'Unauthorized'], 401)],
        'unreachable' => [fn () => Http::failedConnection()],
    ]);

    it('rejects a blank key or one with spaces before calling Greptile', function (string $apiKey): void {
        expectValidationError(fn () => UpdateGreptileApiKeyData::validate(['api_key' => $apiKey]), 'api_key');

        Http::assertNothingSent();
    })->with(['blank' => '', 'with a space' => 'greptile key']);

    it('asks the Greptile address set in config', function (): void {
        $fixture = stackFixture();
        config(['services.greptile.url' => 'https://greptile.example.test/']);
        Http::fake(['greptile.example.test/v1/whoami' => Http::response(['role' => 'ADMIN'])]);

        app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_secret']));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://greptile.example.test/v1/whoami');
    });
});

describe('ClearGreptileApiKey action', function (): void {
    it('removes the stack key and leaves another stack alone', function (): void {
        $fixture = stackFixture();
        $other = stackFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $other['stack']->id]);

        $result = app(ClearGreptileApiKey::class)->handle($fixture['admin']);

        expect($result->has_api_key)->toBeFalse()
            ->and(StackGreptileSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse()
            ->and(StackGreptileSetting::query()->where('stack_id', $other['stack']->id)->exists())->toBeTrue();
    });
});

describe('SetGreptileMinimumScore action', function (): void {
    it('sets the score for the admin\'s stack only, and keeps it when the key is removed', function (): void {
        $fixture = stackFixture();
        $other = stackFixture();

        $result = app(SetGreptileMinimumScore::class)->handle($fixture['admin'], SetGreptileMinimumScoreData::from(['minimum_score' => 5]));

        expect($result->minimum_score)->toBe(5)
            ->and(app(ClearGreptileApiKey::class)->handle($fixture['admin'])->minimum_score)->toBe(5)
            ->and(app(GetGreptileSettings::class)->handle($other['admin'])->minimum_score)->toBe(3);
    });

    it('refuses a score Greptile cannot give', function (int $score): void {
        expectValidationError(fn () => SetGreptileMinimumScoreData::validate(['minimum_score' => $score]), 'minimum_score');
    })->with([0, 6]);
});

describe('GetGreptileSettings action', function (): void {
    it('reports a saved key without the key', function (): void {
        $fixture = stackFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(GetGreptileSettings::class)->handle($fixture['member']);

        expect($result->has_api_key)->toBeTrue()
            ->and($result->api_key_unreadable)->toBeFalse()
            ->and(json_encode($result))->not->toContain('greptile_test_key');
    });

    it('reports no key for a stack without settings', function (): void {
        expect(app(GetGreptileSettings::class)->handle(stackFixture()['admin'])->has_api_key)->toBeFalse();
    });

    it('reports a key that can no longer be decrypted as unreadable', function (): void {
        $fixture = stackFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_greptile_settings')->where('stack_id', $fixture['stack']->id)->update(['api_key' => 'not-encrypted']);

        $result = app(GetGreptileSettings::class)->handle($fixture['admin']);

        expect($result->has_api_key)->toBeFalse()
            ->and($result->api_key_unreadable)->toBeTrue();
    });
});
