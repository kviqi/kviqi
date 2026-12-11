<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\StackGitHubApp;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class CompleteGitHubAppSetup
{
    public function __construct(
        private readonly GitHubClient $gitHubClient,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Swap the code GitHub sent back for the new app's id and private key, and keep them for the
     * stack, replacing an app it had. The `state` must be one this admin started, and works once.
     *
     * @throws ValidationException
     */
    public function handle(User $admin, string $code, string $state): StackGitHubApp
    {
        $started = Cache::pull(StartGitHubAppSetup::stateKey($state));

        if (! is_array($started) || $started['user_id'] !== $admin->id || $started['stack_id'] !== $admin->stack_id) {
            throw ValidationException::withMessages([
                'code' => [__('This GitHub App setup has expired or was started by someone else. Start it again.')],
            ]);
        }

        $app = preg_match('/^[A-Za-z0-9_-]+$/', $code) === 1
            ? $this->gitHubClient->post(null, "/app-manifests/{$code}/conversions")
            : null;

        $appId = $app['id'] ?? null;
        $slug = $app['slug'] ?? null;
        $privateKey = $app['pem'] ?? null;

        if (! is_int($appId) || ! is_string($slug) || ! is_string($privateKey)) {
            throw ValidationException::withMessages([
                'code' => [__('GitHub did not send the new app back. Start the setup again.')],
            ]);
        }

        $botUserId = $this->gitHubClient->get(null, '/users/'.rawurlencode($slug.'[bot]'))['id'] ?? null;

        $stackApp = StackGitHubApp::query()->updateOrCreate(
            ['stack_id' => $admin->stack_id],
            [
                'app_id' => $appId,
                'slug' => $slug,
                'name' => is_string($app['name'] ?? null) ? $app['name'] : $slug,
                'owner_login' => is_string($app['owner']['login'] ?? null) ? $app['owner']['login'] : '',
                'private_key' => $privateKey,
                'bot_user_id' => is_int($botUserId) ? $botUserId : null,
            ],
        );

        $this->broadcastStackChange->forUser($admin, 'github_app');

        return $stackApp;
    }
}
