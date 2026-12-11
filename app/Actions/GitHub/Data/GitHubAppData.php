<?php

namespace App\Actions\GitHub\Data;

use App\Models\StackGitHubApp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The stack's kviqi GitHub App, without its keys. `installations` is null when GitHub couldn't be
 * asked. `key_unreadable` means its private key can no longer be decrypted, so it must be made again.
 */
#[TypeScript]
class GitHubAppData extends Data
{
    /**
     * @param  list<GitHubAppInstallationData>|null  $installations
     */
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $bot_name,
        public readonly string $owner_login,
        public readonly string $html_url,
        public readonly string $install_url,
        #[DataCollectionOf(GitHubAppInstallationData::class)]
        public readonly ?array $installations,
        public readonly bool $key_unreadable,
    ) {}

    /**
     * @param  list<GitHubAppInstallationData>|null  $installations
     */
    public static function fromModel(StackGitHubApp $app, ?array $installations): self
    {
        return new self(
            name: $app->name,
            slug: $app->slug,
            bot_name: $app->botName(),
            owner_login: $app->owner_login,
            html_url: $app->appUrl(),
            install_url: $app->installUrl(),
            installations: $installations,
            key_unreadable: $app->private_key === null,
        );
    }
}
