<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubAppManifestData;
use App\Actions\GitHub\Data\StartGitHubAppSetupData;
use App\Actions\GitHub\Helpers\GitHubAppClient;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class StartGitHubAppSetup
{
    /**
     * How long GitHub's answer is waited for.
     */
    public const int STATE_SECONDS = 60 * 60;

    /**
     * The app manifest for GitHub's "create an app from a manifest" flow. The browser posts it to
     * GitHub, the admin creates the app there, and GitHub sends them back to `CompleteGitHubAppSetup`
     * with a code and this `state`, which only works once, for this admin. The app is private, has
     * no webhooks, and only the permissions a run's token uses.
     */
    public function handle(User $admin, StartGitHubAppSetupData $data): GitHubAppManifestData
    {
        $state = Str::random(40);

        Cache::put(self::stateKey($state), ['user_id' => $admin->id, 'stack_id' => $admin->stack_id], self::STATE_SECONDS);

        $appUrl = rtrim((string) config('app.url'), '/');
        $manifest = [
            'name' => $data->name,
            'url' => $appUrl,
            'description' => 'Shared kviqi agents push code and open pull requests as this app.',
            'redirect_url' => route('github-settings.app.callback'),
            'hook_attributes' => ['url' => $appUrl, 'active' => false],
            'public' => false,
            'default_permissions' => GitHubAppClient::RUN_PERMISSIONS,
            'default_events' => [],
        ];

        $createUrl = filled($data->organization)
            ? "https://github.com/organizations/{$data->organization}/settings/apps/new"
            : 'https://github.com/settings/apps/new';

        return new GitHubAppManifestData(
            url: $createUrl.'?state='.$state,
            manifest: (string) json_encode($manifest, JSON_UNESCAPED_SLASHES),
        );
    }

    public static function stateKey(string $state): string
    {
        return 'github-app-manifest:'.hash('sha256', $state);
    }
}
