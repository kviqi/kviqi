<?php

namespace App\Actions\Conversation\Data;

use App\Enums\ConversationMessageKind;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent sends to the person who started its run, through the `send_message` tool.
 */
#[TypeScript]
class SendAgentMessageData extends Data
{
    public const int MAX_BODY_LENGTH = 10000;

    public function __construct(
        public readonly string $body,
        public readonly ConversationMessageKind $kind = ConversationMessageKind::Message,
        public readonly ?string $task = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'kind' => ['sometimes', 'bail', 'string', Rule::enum(ConversationMessageKind::class)->only(ConversationMessageKind::sendable())],
            'task' => ['nullable', 'string', 'max:32'],
        ];
    }
}
