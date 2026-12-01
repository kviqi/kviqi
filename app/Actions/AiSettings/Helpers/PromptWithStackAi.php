<?php

namespace App\Actions\AiSettings\Helpers;

use App\Models\StackAiSetting;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Responses\AgentResponse;
use Throwable;

/**
 * Prompts an agent with a stack's own AI settings (Settings → AI): its provider, model and key.
 */
class PromptWithStackAi
{
    public function __construct(
        private readonly ApplyStackAiCredentials $applyStackAiCredentials,
    ) {}

    /**
     * The stack's AI settings, when they are ready to use.
     */
    public function settings(int $stackId): ?StackAiSetting
    {
        $settings = StackAiSetting::query()->where('stack_id', $stackId)->first();

        return $settings !== null && $settings->isReady() ? $settings : null;
    }

    /**
     * The agent's answer, or null when the AI failed, which is reported.
     *
     * @param  list<mixed>  $attachments
     */
    public function handle(StackAiSetting $settings, Agent $agent, string $prompt, array $attachments = [], int $timeout = 60): ?AgentResponse
    {
        try {
            $this->applyStackAiCredentials->handle($settings);

            return $agent->prompt(
                $prompt,
                attachments: $attachments,
                provider: Lab::from($settings->provider->value),
                model: $settings->model,
                timeout: $timeout,
            );
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
