<?php

namespace App\Actions\GitHub\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where to make the stack's kviqi GitHub App: on an organization, or on the admin's own GitHub
 * account when `organization` is empty. The app can only be installed on the account it's made on.
 */
#[TypeScript]
class StartGitHubAppSetupData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $organization = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            // GitHub's limit for an app's name.
            'name' => ['required', 'string', 'max:34'],
            // GitHub's rules for an organization's login.
            'organization' => ['nullable', 'string', 'max:39', 'regex:/^[A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9]))*$/'],
        ];
    }
}
