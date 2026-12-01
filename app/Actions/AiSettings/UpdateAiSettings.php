<?php

namespace App\Actions\AiSettings;

use App\Actions\AiSettings\Data\AiSettingsData;
use App\Actions\AiSettings\Data\UpdateAiSettingsData;
use App\Actions\AiSettings\Helpers\AiProviderCatalog;
use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\AiProvider;
use App\Models\StackAiSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAiSettings
{
    public function __construct(
        private readonly AiProviderCatalog $catalog,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Persist stack-level AI provider, model, and optional API key.
     *
     * @throws ValidationException
     */
    public function handle(User $user, UpdateAiSettingsData $data): AiSettingsData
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

        if (! $this->catalog->allows($data->provider, $data->model)) {
            throw ValidationException::withMessages([
                'model' => ['The selected model is not available for this provider.'],
            ]);
        }

        $result = DB::transaction(function () use ($user, $data): AiSettingsData {
            $settings = StackAiSetting::query()->firstOrCreate(
                ['stack_id' => $user->stack_id],
                [
                    'enabled' => false,
                    'provider' => AiProvider::Gemini,
                    'model' => $this->catalog->defaultModel(AiProvider::Gemini),
                ],
            );

            $apiKey = filled($data->api_key) ? $data->api_key : $settings->api_key;

            if ($data->enabled && blank($apiKey)) {
                throw ValidationException::withMessages([
                    'api_key' => ['An API key is required to enable standup AI.'],
                ]);
            }

            $settings->update([
                'enabled' => $data->enabled,
                'provider' => $data->provider,
                'model' => $data->model,
                'api_key' => $apiKey,
            ]);

            $settings->refresh();

            return new AiSettingsData(
                enabled: $settings->enabled,
                provider: $settings->provider,
                model: $settings->model,
                has_api_key: $settings->hasApiKey(),
            );
        });

        $this->broadcastStackChange->forUser($user, 'ai_settings', null);

        return $result;
    }
}
