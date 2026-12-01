<?php

namespace App\Actions\McpConnection\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An AI app asking to use kviqi as the signed-in person, shown on the consent page.
 * The page posts `auth_token`, `state` and `client_id` back to Passport to approve or deny,
 * as a plain form, because approving redirects to the app's own site.
 */
#[TypeScript]
class OAuthConsentData extends Data
{
    public function __construct(
        public readonly string $client_name,
        /** Where the person is sent after approving, so they can tell who is asking. */
        public readonly ?string $redirect_host,
        public readonly string $client_id,
        public readonly string $auth_token,
        public readonly ?string $state,
        public readonly string $csrf_token,
    ) {}
}
