<?php

namespace App\Actions\TaskComment\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateTaskCommentData extends Data
{
    public const int MAX_BODY_LENGTH = 10000;

    /**
     * @param  list<string>|null  $mentioned_user_emails
     */
    public function __construct(
        public readonly string $body,
        public readonly ?string $parent_public_id = null,
        public readonly ?array $mentioned_user_emails = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'parent_public_id' => ['nullable', 'string', 'size:10', 'exists:task_comments,public_id'],
            'mentioned_user_emails' => ['nullable', 'array'],
            'mentioned_user_emails.*' => ['bail', 'required', 'email', 'max:255'],
        ];
    }
}
