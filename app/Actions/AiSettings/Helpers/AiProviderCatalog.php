<?php

namespace App\Actions\AiSettings\Helpers;

use App\Enums\AiProvider;

class AiProviderCatalog
{
    /**
     * Providers and models available for stack BYOK standup generation.
     *
     * @return list<array{value: string, label: string, models: list<string>}>
     */
    public function options(): array
    {
        return [
            [
                'value' => AiProvider::Gemini->value,
                'label' => 'Google Gemini',
                'models' => [
                    'gemini-3.6-flash',
                    'gemini-3.5-flash-lite',
                    'gemini-2.5-flash',
                    'gemini-2.5-pro',
                ],
            ],
            [
                'value' => AiProvider::OpenAI->value,
                'label' => 'OpenAI',
                'models' => [
                    'gpt-5.4',
                    'gpt-5.4-nano',
                    'gpt-4.1',
                    'gpt-4o-mini',
                ],
            ],
            [
                'value' => AiProvider::Anthropic->value,
                'label' => 'Anthropic',
                'models' => [
                    'claude-sonnet-5',
                    'claude-haiku-4-5-20251001',
                    'claude-opus-4-8',
                ],
            ],
            [
                'value' => AiProvider::OpenRouter->value,
                'label' => 'OpenRouter',
                'models' => [
                    'openai/gpt-4o-mini',
                    'anthropic/claude-sonnet-4',
                    'google/gemini-2.5-flash',
                ],
            ],
        ];
    }

    /**
     * Default model for a provider.
     */
    public function defaultModel(AiProvider $provider): string
    {
        return match ($provider) {
            AiProvider::Gemini => 'gemini-3.6-flash',
            AiProvider::OpenAI => 'gpt-5.4',
            AiProvider::Anthropic => 'claude-sonnet-5',
            AiProvider::OpenRouter => 'openai/gpt-4o-mini',
        };
    }

    /**
     * Whether the model is allowed for the given provider.
     */
    public function allows(AiProvider $provider, string $model): bool
    {
        if ($provider === AiProvider::OpenRouter) {
            return preg_match('/^[a-z0-9][a-z0-9._-]*\/[A-Za-z0-9][A-Za-z0-9._:-]*$/', $model) === 1;
        }

        foreach ($this->options() as $option) {
            if ($option['value'] === $provider->value) {
                return in_array($model, $option['models'], true);
            }
        }

        return false;
    }
}
