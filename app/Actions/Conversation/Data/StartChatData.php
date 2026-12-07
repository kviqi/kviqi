<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new chat with one of the person's own agents, and optionally its first message, the container
 * (a project, sprint or list) it belongs to, and the tasks it is about, up to
 * `StartTasksChatData::MAX_TASKS`.
 */
#[TypeScript]
class StartChatData extends Data
{
    /**
     * @param  list<string>  $task_public_ids  tasks the chat is about
     * @param  string|null  $container_public_id  the container the chat belongs to
     */
    public function __construct(
        public readonly string $agent_public_id,
        public readonly ?string $title = null,
        public readonly ?string $body = null,
        public readonly array $task_public_ids = [],
        public readonly ?string $container_public_id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'max:32'],
            'title' => ['nullable', 'string', 'max:'.RenameChatData::MAX_TITLE_LENGTH],
            'body' => ['nullable', 'string', 'max:'.ReplyToConversationData::MAX_BODY_LENGTH],
            'task_public_ids' => ['array', 'max:'.StartTasksChatData::MAX_TASKS],
            'task_public_ids.*' => ['required', 'string', 'max:32', 'distinct'],
            'container_public_id' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'task_public_ids.max' => 'A chat can be about at most '.StartTasksChatData::MAX_TASKS.' tasks.',
        ];
    }
}
