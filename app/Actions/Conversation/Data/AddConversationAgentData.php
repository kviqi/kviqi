<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the person's own agents to add to a chat or channel.
 */
#[TypeScript]
class AddConversationAgentData extends Data
{
    public function __construct(
        public readonly string $agent_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'max:32'],
        ];
    }
}
