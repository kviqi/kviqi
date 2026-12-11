<?php

namespace App\Actions\MailSettings\Data;

use App\Enums\MailProvider;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateStackMailSettingsData extends Data
{
    public function __construct(
        public readonly MailProvider $provider,
        public readonly string $from_address,
        public readonly ?string $from_name = null,
        public readonly ?string $host = null,
        public readonly ?int $port = null,
        public readonly ?string $scheme = null,
        public readonly ?string $username = null,
        public readonly ?string $secret = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'provider' => ['required', 'string', Rule::enum(MailProvider::class)],
            'from_address' => ['required', 'string', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'host' => ['required_if:provider,'.MailProvider::Smtp->value, 'nullable', 'string', 'max:255'],
            'port' => ['required_if:provider,'.MailProvider::Smtp->value, 'nullable', 'integer', 'min:1', 'max:65535'],
            'scheme' => ['nullable', 'string', Rule::in(['smtp', 'smtps'])],
            'username' => ['nullable', 'string', 'max:255'],
            'secret' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
