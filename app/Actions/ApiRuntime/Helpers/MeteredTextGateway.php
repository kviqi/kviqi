<?php

namespace App\Actions\ApiRuntime\Helpers;

use Generator;
use Laravel\Ai\Contracts\Gateway\StepTextGateway;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Gateway\StepContext;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\TextGenerationOptions;

/**
 * A provider's text gateway that checks a run's limits before each step the model takes and adds
 * up what each step used (`ApiRunGuard`), so a run stops between steps instead of after its
 * last one.
 */
class MeteredTextGateway implements StepTextGateway
{
    public function __construct(
        private readonly StepTextGateway $gateway,
        private readonly ApiRunGuard $guard,
    ) {}

    public function generateTextStep(
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): StepResponse {
        $this->guard->beforeStep();

        $response = $this->gateway->generateTextStep($provider, $model, $instructions, $messages, $tools, $schema, $options, $timeout, $stepContext);

        $this->guard->afterStep($response->usage);

        return $response;
    }

    public function generateStreamStep(
        string $invocationId,
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): Generator {
        $this->guard->beforeStep();

        $response = yield from $this->gateway->generateStreamStep($invocationId, $provider, $model, $instructions, $messages, $tools, $schema, $options, $timeout, $stepContext);

        if ($response instanceof StepResponse) {
            $this->guard->afterStep($response->usage);
        }

        return $response;
    }
}
