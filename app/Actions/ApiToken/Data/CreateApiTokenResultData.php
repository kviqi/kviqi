<?php

namespace App\Actions\ApiToken\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Returned once when a token is created.
 * The plain-text token value is only available at this point and will never be returned again.
 */
#[TypeScript]
class CreateApiTokenResultData extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly ApiTokenData $api_token,
    ) {}
}
