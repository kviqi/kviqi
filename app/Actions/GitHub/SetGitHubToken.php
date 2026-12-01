<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubSettingsData;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\StackGitHubSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SetGitHubToken
{
    public function __construct(
        private readonly GitHubClient $gitHubClient,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Check the token with one call to GitHub, then store it encrypted for the actor's stack.
     *
     * @throws ValidationException when GitHub does not accept the token
     */
    public function handle(User $actor, UpdateGitHubTokenData $data): GitHubSettingsData
    {
        $gitHubUser = $this->gitHubClient->get($data->token, '/user');
        $login = $gitHubUser['login'] ?? null;

        if (! is_string($login) || $login === '') {
            throw ValidationException::withMessages([
                'token' => ['GitHub did not accept this token, or could not be reached.'],
            ]);
        }

        $settings = StackGitHubSetting::query()->updateOrCreate(
            ['stack_id' => $actor->stack_id],
            [
                'token' => $data->token,
                'token_login' => $login,
                'token_verified_at' => now(),
            ],
        );

        $this->broadcastStackChange->forUser($actor, 'github_settings');

        return GitHubSettingsData::fromModel($settings);
    }
}
