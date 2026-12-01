<?php

namespace App\Actions\AiSettings;

use App\Actions\AiSettings\Data\AiProviderOptionData;
use App\Actions\AiSettings\Data\AiSettingsData;
use App\Actions\AiSettings\Data\AiSettingsPageData;
use App\Actions\AiSettings\Helpers\AiProviderCatalog;
use App\Enums\AiProvider;
use App\Models\StackAiSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\DataCollection;

class GetAiSettings
{
    public function __construct(
        private readonly AiProviderCatalog $catalog,
    ) {}

    /**
     * Return the stack AI settings page payload for an administrator.
     *
     * @throws ValidationException
     */
    public function handle(User $user): AiSettingsPageData
    {
        if (! $user->hasStack()) {
            throw ValidationException::withMessages([
                'stack' => ['Complete workspace onboarding first.'],
            ]);
        }

        if (! $user->is_admin && ! $user->isStackAdmin()) {
            throw ValidationException::withMessages([
                'stack' => ['Only stack administrators can manage AI settings.'],
            ]);
        }

        $settings = StackAiSetting::query()->where('stack_id', $user->stack_id)->first();

        $providers = collect($this->catalog->options())
            ->map(fn (array $option): AiProviderOptionData => new AiProviderOptionData(
                value: $option['value'],
                label: $option['label'],
                models: $option['models'],
            ));

        return new AiSettingsPageData(
            settings: new AiSettingsData(
                enabled: (bool) ($settings?->enabled),
                provider: $settings?->provider ?? AiProvider::Gemini,
                model: $settings?->model ?? $this->catalog->defaultModel(AiProvider::Gemini),
                has_api_key: (bool) ($settings?->hasApiKey()),
            ),
            providers: AiProviderOptionData::collect($providers, DataCollection::class),
        );
    }
}
