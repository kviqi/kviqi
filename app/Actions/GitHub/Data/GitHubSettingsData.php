<?php

namespace App\Actions\GitHub\Data;

use App\Models\StackGitHubSetting;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the GitHub settings page shows. The token itself is never included.
 * `token_unreadable` means a token is stored but can no longer be decrypted, so a new one must be saved.
 */
#[TypeScript]
class GitHubSettingsData extends Data
{
    public function __construct(
        public readonly bool $has_token,
        public readonly ?string $token_login,
        public readonly ?string $token_verified_at,
        public readonly bool $token_unreadable,
    ) {}

    public static function fromModel(?StackGitHubSetting $settings): self
    {
        if ($settings === null || blank($settings->token)) {
            return new self(
                has_token: false,
                token_login: null,
                token_verified_at: null,
                token_unreadable: filled($settings?->getAttributes()['token'] ?? null),
            );
        }

        return new self(
            has_token: true,
            token_login: $settings->token_login,
            token_verified_at: $settings->token_verified_at?->toIso8601String(),
            token_unreadable: false,
        );
    }
}
