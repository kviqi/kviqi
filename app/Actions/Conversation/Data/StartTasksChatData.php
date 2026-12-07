<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new chat with one of the person's own agents about tasks (`StartTasksChat`): the tasks it is
 * about, and whole containers whose open top-level tasks it adds, up to `MAX_TASKS` in all, with
 * the question as its first message.
 */
#[TypeScript]
class StartTasksChatData extends Data
{
    /**
     * The most tasks a chat can be about.
     */
    public const int MAX_TASKS = 50;

    /**
     * The most containers whose tasks a chat can add at once.
     */
    public const int MAX_CONTAINERS = 5;

    /**
     * @param  list<string>  $task_public_ids  tasks the chat is about
     * @param  list<string>  $container_public_ids  containers whose tasks the chat is also about
     */
    public function __construct(
        public readonly string $agent_public_id,
        public readonly string $body,
        public readonly ?string $title = null,
        public readonly array $task_public_ids = [],
        public readonly array $container_public_ids = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'max:32'],
            'body' => ['required', 'string', 'max:'.ReplyToConversationData::MAX_BODY_LENGTH],
            'title' => ['nullable', 'string', 'max:'.RenameChatData::MAX_TITLE_LENGTH],
            'task_public_ids' => ['required_without:container_public_ids', 'array', 'max:'.self::MAX_TASKS],
            'task_public_ids.*' => ['required', 'string', 'max:32', 'distinct'],
            'container_public_ids' => ['array', 'max:'.self::MAX_CONTAINERS],
            'container_public_ids.*' => ['required', 'string', 'max:32', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'body.required' => 'Write what you want to ask about the tasks.',
            'task_public_ids.required_without' => 'Pick at least one task or list.',
        ];
    }
}
