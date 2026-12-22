<?php

namespace App\Actions\Greptile\Data;

use App\Models\StackGreptileSetting;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the Greptile section of the GitHub settings page shows. The key itself is never included.
 * `api_key_unreadable` means a key is stored but can no longer be decrypted, so a new one must be saved.
 */
#[TypeScript]
class GreptileSettingsData extends Data
{
    public function __construct(
        public readonly bool $has_api_key,
        public readonly ?string $api_key_verified_at,
        public readonly bool $api_key_unreadable,
    ) {}

    public static function fromModel(?StackGreptileSetting $settings): self
    {
        if ($settings === null || blank($settings->api_key)) {
            return new self(
                has_api_key: false,
                api_key_verified_at: null,
                api_key_unreadable: filled($settings?->getAttributes()['api_key'] ?? null),
            );
        }

        return new self(
            has_api_key: true,
            api_key_verified_at: $settings->api_key_verified_at?->toIso8601String(),
            api_key_unreadable: false,
        );
    }
}
