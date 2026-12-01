<?php

namespace App\Actions\DeviceSignIn\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The personal token is returned once, in the poll that sees the approval.
 */
#[TypeScript]
class DeviceSignInStatusData extends Data
{
    public function __construct(
        public readonly bool $approved,
        public readonly ?string $token = null,
    ) {}
}
