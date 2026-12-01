<?php

namespace App\Actions\AiSettings\Data;

use App\Enums\AiProvider;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateAiSettingsData extends Data
{
    public function __construct(
        public readonly bool $enabled,
        public readonly AiProvider $provider,
        public readonly string $model,
        public readonly ?string $api_key,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'enabled' => ['bail', 'required', 'boolean'],
            'provider' => ['bail', 'required', 'string', Rule::enum(AiProvider::class)],
            'model' => ['bail', 'required', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:2048'],
        ];
    }
}
