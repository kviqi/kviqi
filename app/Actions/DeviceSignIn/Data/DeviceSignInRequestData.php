<?php

namespace App\Actions\DeviceSignIn\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A pending sign-in, shown on the approval page so people see which device they let in.
 */
#[TypeScript]
class DeviceSignInRequestData extends Data
{
    public function __construct(
        public readonly string $user_code,
        public readonly string $device_name,
    ) {}
}
