<?php

namespace App\Actions\NotificationSettings\Data;

use App\Enums\EmailNotificationMode;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateNotificationSettingsData extends Data
{
    public function __construct(
        public readonly ?bool $email_assigned = null,
        public readonly ?bool $email_mentioned = null,
        public readonly ?bool $email_replied = null,
        public readonly ?bool $email_agent_waiting = null,
        public readonly ?EmailNotificationMode $email_mode = null,
        public readonly ?int $digest_hour = null,
        public readonly ?string $digest_timezone = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'email_assigned' => ['nullable', 'boolean'],
            'email_mentioned' => ['nullable', 'boolean'],
            'email_replied' => ['nullable', 'boolean'],
            'email_agent_waiting' => ['nullable', 'boolean'],
            'email_mode' => ['nullable', 'string', Rule::enum(EmailNotificationMode::class)],
            'digest_hour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'digest_timezone' => ['nullable', 'string', 'timezone:all', 'max:64'],
        ];
    }
}
