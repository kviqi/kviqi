<?php

use App\Actions\AiSettings\GetAiSettings;
use App\Enums\AiProvider;
use App\Models\StackAiSetting;

describe('GetAiSettings action', function (): void {
    it('returns default settings when none are stored', function (): void {
        $fixture = stackFixture();

        $result = app(GetAiSettings::class)->handle($fixture['admin']);

        expect($result->settings->enabled)->toBeFalse();
        expect($result->settings->provider)->toBe(AiProvider::Gemini);
        expect($result->settings->has_api_key)->toBeFalse();
        expect($result->providers->count())->toBeGreaterThan(0);
        expect(StackAiSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('rejects members who are not stack administrators', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(GetAiSettings::class)->handle($fixture['member']),
            'stack',
        );
    });

    it('returns stored settings without the API key', function (): void {
        $fixture = stackFixture();
        StackAiSetting::factory()->enabled()->create([
            'stack_id' => $fixture['stack']->id,
            'api_key' => 'secret-key',
        ]);

        $result = app(GetAiSettings::class)->handle($fixture['admin']);

        expect($result->settings->enabled)->toBeTrue();
        expect($result->settings->has_api_key)->toBeTrue();
        expect($result->settings->toArray())->not->toHaveKey('api_key');
    });
});
