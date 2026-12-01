<?php

namespace App\Actions\ApiRuntime\Helpers;

use Laravel\Ai\Responses\Data\Usage;

/**
 * What tokens cost on a model, from `config/agent-prices.php`.
 */
class ApiRunCost
{
    /**
     * The cost of the usage in US dollars. A model with no price costs null or, for a run's cost
     * cap, the `unknown` price.
     */
    public function of(string $model, Usage $usage, bool $orUnknownPrice = false): ?float
    {
        $prices = $this->prices($model) ?? ($orUnknownPrice ? (array) config('agent-prices.unknown') : null);

        return $prices === null ? null : $this->priced($usage, $prices);
    }

    /**
     * @return array<string, float|int>|null
     */
    private function prices(string $model): ?array
    {
        $models = (array) config('agent-prices.models');
        $name = str_contains($model, '/') ? str_replace('.', '-', substr($model, strrpos($model, '/') + 1)) : $model;
        $prices = $models[$model] ?? $models[$name] ?? null;

        return is_array($prices) ? $prices : null;
    }

    /**
     * @param  array<string, float|int>  $prices
     */
    private function priced(Usage $usage, array $prices): float
    {
        $input = (float) ($prices['input'] ?? 0);

        return round((
            $usage->promptTokens * $input
            + $usage->completionTokens * (float) ($prices['output'] ?? 0)
            + $usage->cacheWriteInputTokens * (float) ($prices['cache_write'] ?? $input * 1.25)
            + $usage->cacheReadInputTokens * (float) ($prices['cache_read'] ?? $input / 10)
        ) / 1_000_000, 6);
    }
}
