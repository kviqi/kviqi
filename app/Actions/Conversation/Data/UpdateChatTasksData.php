<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change to the tasks a chat is about (`UpdateChatTasks`): tasks to add and tasks to take away,
 * by public id. At least one of them is needed.
 */
#[TypeScript]
class UpdateChatTasksData extends Data
{
    /**
     * @param  list<string>  $add  tasks the chat is also about from now on
     * @param  list<string>  $remove  tasks the chat is no longer about
     */
    public function __construct(
        public readonly array $add = [],
        public readonly array $remove = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'add' => ['required_without:remove', 'array', 'max:'.StartTasksChatData::MAX_TASKS],
            'add.*' => ['required', 'string', 'max:32', 'distinct'],
            'remove' => ['array', 'max:'.StartTasksChatData::MAX_TASKS],
            'remove.*' => ['required', 'string', 'max:32', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'add.required_without' => 'Add or remove at least one task.',
            'add.max' => 'A chat can be about at most '.StartTasksChatData::MAX_TASKS.' tasks.',
        ];
    }
}
