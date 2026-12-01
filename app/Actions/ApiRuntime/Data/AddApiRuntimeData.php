<?php

namespace App\Actions\ApiRuntime\Data;

use App\Actions\ApiRuntime\AddApiRuntime;
use App\Enums\AiProvider;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An API machine to add: the provider, its API key, the model its agents use when they don't
 * name one, and whether it's shared with the stack.
 */
#[TypeScript]
class AddApiRuntimeData extends Data
{
    public function __construct(
        public readonly AiProvider $provider,
        public readonly string $api_key,
        public readonly ?string $default_model = null,
        public readonly bool $shared = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(array_map(fn (AiProvider $provider): string => $provider->value, AddApiRuntime::PROVIDERS))],
            'api_key' => ['required', 'string', 'max:512'],
            'default_model' => ['nullable', 'string', 'max:255'],
            'shared' => ['sometimes', 'boolean'],
        ];
    }
}
