<?php

namespace App\Actions\ApiRuntime\Helpers;

use App\Enums\AiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Checks an API key with its provider before kviqi keeps it, by asking for something every
 * working key may read: its list of models, or for OpenRouter the key itself.
 */
class ApiProviderClient
{
    public const int TIMEOUT_SECONDS = 10;

    public const int CONNECT_TIMEOUT_SECONDS = 5;

    /**
     * Why the provider refused the key, or null when it accepted it.
     */
    public function refusal(AiProvider $provider, string $key): ?string
    {
        try {
            $response = match ($provider) {
                AiProvider::Anthropic => $this->request()->withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])->get(config('ai.providers.anthropic.url').'/models'),
                AiProvider::OpenAI => $this->request()->withToken($key)->get(config('ai.providers.openai.url').'/models'),
                AiProvider::OpenRouter => $this->request()->withToken($key)->get('https://openrouter.ai/api/v1/key'),
                AiProvider::Gemini => null,
            };
        } catch (ConnectionException) {
            return 'it could not be reached.';
        }

        if ($response === null) {
            return 'that provider is not supported here.';
        }

        return $response->successful() ? null : "it answered {$response->status()}.";
    }

    private function request(): PendingRequest
    {
        return Http::acceptJson()->timeout(self::TIMEOUT_SECONDS)->connectTimeout(self::CONNECT_TIMEOUT_SECONDS);
    }
}
