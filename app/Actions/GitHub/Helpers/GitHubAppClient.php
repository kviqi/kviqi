<?php

namespace App\Actions\GitHub\Helpers;

use App\Actions\GitHub\Data\GitHubAppInstallationData;
use App\Models\StackGitHubApp;

/**
 * Acts as a stack's kviqi GitHub App: signs the app's JSON Web Token with its private key, and
 * with it reads the app's installations and makes installation tokens.
 */
class GitHubAppClient
{
    /**
     * How long the app's token lives. GitHub allows at most ten minutes.
     */
    private const int JWT_SECONDS = 9 * 60;

    /**
     * The most a run's token may do, and so what the app asks for: push to the repository, and
     * open and review pull requests. Each run asks for less when it needs less.
     *
     * @var array<string, string>
     */
    public const array RUN_PERMISSIONS = [
        'contents' => 'write',
        'pull_requests' => 'write',
        'metadata' => 'read',
    ];

    public function __construct(private readonly GitHubClient $gitHubClient) {}

    /**
     * An installation token for one repository with `$permissions` (at most `RUN_PERMISSIONS`),
     * valid for an hour, or null when the app isn't installed on it, its key can't be read, or
     * GitHub can't be reached.
     *
     * @param  array<string, string>  $permissions
     */
    public function repositoryToken(StackGitHubApp $app, string $owner, string $repository, array $permissions): ?string
    {
        $jwt = $this->jwt($app);

        if ($jwt === null) {
            return null;
        }

        $installationId = $this->gitHubClient->get($jwt, "/repos/{$owner}/{$repository}/installation")['id'] ?? null;

        if (! is_int($installationId)) {
            return null;
        }

        $token = $this->gitHubClient->post($jwt, "/app/installations/{$installationId}/access_tokens", [
            'repositories' => [$repository],
            'permissions' => $permissions,
        ])['token'] ?? null;

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * The accounts the app is installed on, or null when GitHub can't be asked.
     *
     * @return list<GitHubAppInstallationData>|null
     */
    public function installations(StackGitHubApp $app): ?array
    {
        $jwt = $this->jwt($app);
        $installations = $jwt === null ? null : $this->gitHubClient->get($jwt, '/app/installations', ['per_page' => 100]);

        if (! is_array($installations) || ! array_is_list($installations)) {
            return null;
        }

        $accounts = [];

        foreach ($installations as $installation) {
            $account = is_array($installation) ? ($installation['account']['login'] ?? null) : null;

            if (! is_string($account)) {
                continue;
            }

            $selection = $installation['repository_selection'] ?? null;
            $htmlUrl = $installation['html_url'] ?? null;

            $accounts[] = new GitHubAppInstallationData(
                account: $account,
                repository_selection: is_string($selection) ? $selection : 'selected',
                html_url: is_string($htmlUrl) ? $htmlUrl : null,
            );
        }

        return $accounts;
    }

    /**
     * The app's own token, signed with RS256, or null when its key can't be read or used.
     */
    private function jwt(StackGitHubApp $app): ?string
    {
        $privateKey = $app->private_key === null ? false : openssl_pkey_get_private($app->private_key);

        if ($privateKey === false) {
            return null;
        }

        $now = now()->getTimestamp();
        $unsigned = $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.$this->base64Url((string) json_encode([
                // A minute back, in case this server's clock is ahead of GitHub's.
                'iat' => $now - 60,
                'exp' => $now + self::JWT_SECONDS,
                'iss' => (string) $app->app_id,
            ]));

        if (! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        return $unsigned.'.'.$this->base64Url($signature);
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
