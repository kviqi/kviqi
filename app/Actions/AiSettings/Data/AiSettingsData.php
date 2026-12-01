<?php

namespace App\Actions\AiSettings\Data;

use App\Enums\AiProvider;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AiSettingsData extends Data
{
    public function __construct(
        public readonly bool $enabled,
        public readonly AiProvider $provider,
        public readonly string $model,
        public readonly bool $has_api_key,
    ) {}
}
