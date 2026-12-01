<?php

namespace App\Actions\AiSettings\Helpers;

use App\Enums\AiProvider;
use App\Models\StackAiSetting;
use Illuminate\Support\Facades\Config;
use Laravel\Ai\AiManager;

class ApplyStackAiCredentials
{
    public function __construct(
        private readonly AiManager $ai,
    ) {}

    /**
     * Point the AI SDK at this stack's BYOK key for the selected provider.
     */
    public function handle(StackAiSetting $settings): void
    {
        $provider = $settings->provider instanceof AiProvider
            ? $settings->provider->value
            : (string) $settings->provider;

        Config::set("ai.providers.{$provider}.key", $settings->api_key);
        $this->ai->purge($provider);
    }
}
