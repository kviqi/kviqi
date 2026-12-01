<?php

namespace App\Actions\DeviceSignIn\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The device code is shown once and never stored in plain text.
 */
#[TypeScript]
class DeviceSignInStartedData extends Data
{
    public function __construct(
        public readonly string $device_code,
        public readonly string $user_code,
        public readonly string $verification_url,
        public readonly string $expires_at,
        public readonly int $poll_after_seconds,
    ) {}
}
