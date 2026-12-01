<?php

namespace App\Actions\ApiRuntime;

use App\Actions\AgentRuntime\Helpers\GenerateAgentRuntimePublicId;
use App\Actions\AiSettings\Helpers\AiProviderCatalog;
use App\Actions\ApiRuntime\Data\AddApiRuntimeData;
use App\Actions\ApiRuntime\Helpers\ApiProviderClient;
use App\Enums\AiProvider;
use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AddApiRuntime
{
    /** The tool an API machine offers its agents. */
    public const string TOOL = 'api';

    /** The providers an API machine can use. */
    public const array PROVIDERS = [AiProvider::OpenAI, AiProvider::OpenRouter, AiProvider::Anthropic];

    public function __construct(
        private readonly ApiProviderClient $client,
        private readonly AiProviderCatalog $catalog,
        private readonly GenerateAgentRuntimePublicId $generatePublicId,
    ) {}

    /**
     * Add an API machine: kviqi's own server runs general agents on it, calling the provider's
     * API with the key, which must be one the provider accepts. The key is the person's own or,
     * shared, their stack's. Callers check `pair-runtimes`, or `share-runtimes` for a shared one.
     *
     * @throws ValidationException when the provider doesn't accept the key
     */
    public function handle(User $person, AddApiRuntimeData $data): AiRuntime
    {
        $key = trim($data->api_key);
        $refusal = $this->client->refusal($data->provider, $key);

        if ($refusal !== null) {
            throw ValidationException::withMessages([
                'api_key' => ["{$this->label($data->provider)} didn't accept that key: {$refusal}"],
            ]);
        }

        return AiRuntime::create([
            'public_id' => $this->generatePublicId->handle(),
            'stack_id' => $person->stack_id,
            'owner_user_id' => $person->id,
            'is_shared' => $data->shared,
            'name' => "{$this->label($data->provider)} API",
            'kind' => RuntimeKind::Api,
            'provider_key' => $key,
            'capabilities' => [
                'tools' => [['id' => self::TOOL, 'version' => null, 'provider' => $data->provider->value]],
                'default_model' => filled($data->default_model) ? trim($data->default_model) : $this->catalog->defaultModel($data->provider),
            ],
        ]);
    }

    private function label(AiProvider $provider): string
    {
        return collect($this->catalog->options())->firstWhere('value', $provider->value)['label'] ?? $provider->value;
    }
}
