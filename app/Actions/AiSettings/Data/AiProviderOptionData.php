<?php

namespace App\Actions\AiSettings\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AiProviderOptionData extends Data
{
    /**
     * @param  list<string>  $models
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly array $models,
    ) {}
}
