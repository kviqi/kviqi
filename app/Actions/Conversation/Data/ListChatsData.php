<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which of the person's chats to list (`ListChats`): those in one container, those with one agent,
 * or both. Neither lists all their chats.
 */
#[TypeScript]
class ListChatsData extends Data
{
    public function __construct(
        public readonly ?string $container_public_id = null,
        public readonly ?string $agent_public_id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'container_public_id' => ['nullable', 'string', 'max:32'],
            'agent_public_id' => ['nullable', 'string', 'max:32'],
        ];
    }
}
