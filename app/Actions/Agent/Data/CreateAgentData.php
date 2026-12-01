<?php

namespace App\Actions\Agent\Data;

use App\Actions\Shared\Helpers\EmojiRules;
use App\Enums\AgentKind;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateAgentData extends Data
{
    /**
     * @param  array<int, string>  $tools
     */
    public function __construct(
        public readonly string $name,
        public readonly AgentKind $kind,
        public readonly string $runtime_public_id,
        public readonly string $tool,
        public readonly ?string $instructions = null,
        public readonly array $tools = [],
        public readonly ?string $model = null,
        public readonly ?string $avatar_emoji = null,
        public readonly bool $plan_first = false,
        /** The most one run on an API machine may cost, in US dollars; null for the default. */
        public readonly ?float $run_cost_cap_usd = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'kind' => ['bail', 'required', Rule::enum(AgentKind::class)],
            'runtime_public_id' => ['bail', 'required', 'string', 'max:10'],
            'tool' => ['bail', 'required', 'string', 'max:32'],
            'instructions' => ['nullable', 'string'],
            'tools' => ['sometimes', 'array'],
            'tools.*' => ['required', 'string', 'max:64', 'distinct'],
            'model' => ['nullable', 'string', 'max:255'],
            'avatar_emoji' => ['nullable', ...EmojiRules::emoji(EmojiRules::PICTURE_MESSAGE)],
            'plan_first' => ['sometimes', 'boolean'],
            'run_cost_cap_usd' => ['sometimes', 'nullable', 'numeric', 'min:0.01', 'max:1000'],
        ];
    }
}
