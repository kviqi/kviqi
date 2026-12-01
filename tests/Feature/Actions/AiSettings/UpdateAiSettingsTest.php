<?php

use App\Actions\AiSettings\Data\UpdateAiSettingsData;
use App\Actions\AiSettings\UpdateAiSettings;
use App\Enums\AiProvider;
use App\Models\StackAiSetting;

describe('UpdateAiSettings action', function (): void {
    it('stores encrypted BYOK settings for a stack admin', function (): void {
        $fixture = stackFixture();

        $result = app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
            'enabled' => true,
            'provider' => AiProvider::Gemini->value,
            'model' => 'gemini-3.6-flash',
            'api_key' => 'sk-test-gemini',
        ]));

        expect($result->enabled)->toBeTrue();
        expect($result->provider)->toBe(AiProvider::Gemini);
        expect($result->has_api_key)->toBeTrue();

        $stored = StackAiSetting::query()->where('stack_id', $fixture['stack']->id)->firstOrFail();
        expect($stored->api_key)->toBe('sk-test-gemini');
        expect($result->toArray())->not->toHaveKey('api_key');
    });

    it('keeps the existing key when api_key is omitted', function (): void {
        $fixture = stackFixture();
        StackAiSetting::factory()->enabled()->create([
            'stack_id' => $fixture['stack']->id,
            'api_key' => 'existing-key',
        ]);

        $result = app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
            'enabled' => true,
            'provider' => AiProvider::Gemini->value,
            'model' => 'gemini-2.5-flash',
            'api_key' => null,
        ]));

        expect($result->model)->toBe('gemini-2.5-flash');
        expect(StackAiSetting::query()->where('stack_id', $fixture['stack']->id)->value('api_key'))->toBe('existing-key');
    });

    it('rejects enabling without an API key', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
                'enabled' => true,
                'provider' => AiProvider::Gemini->value,
                'model' => 'gemini-3.6-flash',
                'api_key' => null,
            ])),
            'api_key',
        );
    });

    it('stores an OpenRouter model id', function (): void {
        $fixture = stackFixture();

        $result = app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
            'enabled' => true,
            'provider' => AiProvider::OpenRouter->value,
            'model' => 'anthropic/claude-sonnet-4',
            'api_key' => 'sk-or-test',
        ]));

        expect($result->provider)->toBe(AiProvider::OpenRouter);
        expect($result->model)->toBe('anthropic/claude-sonnet-4');
    });

    it('rejects an OpenRouter model that is not a provider and model id', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
                'enabled' => false,
                'provider' => AiProvider::OpenRouter->value,
                'model' => 'gpt-4o-mini',
                'api_key' => null,
            ])),
            'model',
        );
    });

    it('rejects an unknown model for the selected provider', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
                'enabled' => false,
                'provider' => AiProvider::Gemini->value,
                'model' => 'not-a-real-model',
                'api_key' => null,
            ])),
            'model',
        );
    });

    it('rejects members who are not stack administrators', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateAiSettings::class)->handle($fixture['member'], UpdateAiSettingsData::from([
                'enabled' => false,
                'provider' => AiProvider::Gemini->value,
                'model' => 'gemini-3.6-flash',
                'api_key' => null,
            ])),
            'stack',
        );
    });

    it('fails validation when required fields are missing', function (): void {
        expectValidationError(
            fn () => UpdateAiSettingsData::validate([
                'enabled' => true,
            ]),
            'provider',
        );
    });
});
