<?php

namespace App\Actions\TaskComment\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateTaskCommentData extends Data
{
    /**
     * @param  list<string>|null  $mentioned_user_emails
     */
    public function __construct(
        public readonly string $body,
        public readonly ?array $mentioned_user_emails = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:10000'],
            'mentioned_user_emails' => ['nullable', 'array'],
            'mentioned_user_emails.*' => ['bail', 'required', 'email', 'max:255'],
        ];
    }
}
