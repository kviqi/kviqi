<?php

namespace App\Actions\Agent\Data;

use App\Actions\Shared\Helpers\EmojiRules;
use App\Enums\AgentKind;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateAgentData extends Data
{
    /**
     * @param  array<int, string>|null  $tools  Left unchanged when null.
     * @param  string|Optional|null  $avatar_emoji  Left unchanged when not sent, cleared when null.
     * @param  bool|null  $plan_first  Left unchanged when null.
     * @param  float|Optional|null  $run_cost_cap_usd  Left unchanged when not sent, the default when null.
     */
    public function __construct(
        public readonly string $name,
        public readonly AgentKind $kind,
        public readonly bool $active,
        public readonly string $runtime_public_id,
        public readonly string $tool,
        public readonly ?string $instructions = null,
        public readonly ?array $tools = null,
        public readonly ?string $model = null,
        public readonly string|Optional|null $avatar_emoji = new Optional,
        public readonly ?bool $plan_first = null,
        public readonly float|Optional|null $run_cost_cap_usd = new Optional,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            ...CreateAgentData::rules($context),
            'active' => ['required', 'boolean'],
            'tools' => ['nullable', 'array'],
            'avatar_emoji' => ['sometimes', 'nullable', ...EmojiRules::emoji(EmojiRules::PICTURE_MESSAGE)],
            'plan_first' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
