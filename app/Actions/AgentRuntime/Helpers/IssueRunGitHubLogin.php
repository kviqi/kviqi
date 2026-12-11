<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Actions\AgentRuntime\Data\RunGitHubData;
use App\Actions\GitHub\Helpers\GitHubAppClient;
use App\Actions\GitHub\Helpers\GitHubAppUnavailable;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\RuntimeKind;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\StackGitHubApp;
use Illuminate\Support\Str;

/**
 * The GitHub login for a shared agent's run on a GitHub repository: the stack's kviqi GitHub App,
 * with a fresh installation token for that repository only. Personal agents run on their owner's
 * machine with its `gh` login, and a stack without an app keeps the shared machine's login.
 * Once a stack has an app, a shared agent never falls back to a person's login: the run fails.
 */
class IssueRunGitHubLogin
{
    /**
     * The first runtime version that uses the run's GitHub login (`RunManifestData::$github`).
     */
    public const string RUNTIME_VERSION = '0.10.0';

    public function __construct(private readonly GitHubAppClient $gitHubAppClient) {}

    /**
     * The run's login, or null when it works with the machine's own `gh` login.
     *
     * @throws GitHubAppUnavailable
     */
    public function handle(AiRuntime $runtime, AiRun $run): ?RunGitHubData
    {
        if ($runtime->kind !== RuntimeKind::Machine || ! $runtime->is_shared || $run->repository_id === null) {
            return null;
        }

        $ownerAndName = $this->gitHubOwnerAndName($run);
        $app = $ownerAndName === null ? null : StackGitHubApp::query()->where('stack_id', $run->stack_id)->first();

        if ($ownerAndName === null || $app === null) {
            return null;
        }

        if (! $runtime->runsAtLeast(self::RUNTIME_VERSION)) {
            throw new GitHubAppUnavailable(__('Update kviqi on this machine to :version or later, so shared agents work as the kviqi GitHub App.', [
                'version' => self::RUNTIME_VERSION,
            ]));
        }

        [$owner, $name] = $ownerAndName;
        $token = $this->gitHubAppClient->repositoryToken($app, $owner, $name, $this->permissions($run));

        if ($token === null) {
            throw new GitHubAppUnavailable(__('The kviqi GitHub App ":app" is not installed on :repository, or GitHub could not be reached. Install it on the repository: :url', [
                'app' => $app->name,
                'repository' => "{$owner}/{$name}",
                'url' => $app->installUrl(),
            ]));
        }

        return new RunGitHubData(
            token: $token,
            name: $app->botName(),
            email: $app->botEmail(),
            requested_by: $run->requester()->value('name'),
        );
    }

    /**
     * The owner and name on github.com of the repository the runtime will clone: the address the
     * run was queued with, so a repository renamed since still gets the right token. Null when it
     * lives somewhere else.
     *
     * @return array{0: string, 1: string}|null
     */
    private function gitHubOwnerAndName(AiRun $run): ?array
    {
        $cloneUrl = $run->context_snapshot['repository']['clone_url'] ?? null;
        $prefix = 'https://github.com/';

        if (! is_string($cloneUrl) || ! str_starts_with($cloneUrl, $prefix)) {
            return null;
        }

        $fullName = Str::of($cloneUrl)->after($prefix)->chopEnd('.git')->toString();

        if (preg_match(UpsertRepositoryData::NAME_PATTERN, $fullName) !== 1) {
            return null;
        }

        [$owner, $name] = explode('/', $fullName, 2);

        return [$owner, $name];
    }

    /**
     * Only what the run does on GitHub: a coding run pushes and opens a pull request, a review
     * posts on one, and a planning run only reads.
     *
     * @return array<string, string>
     */
    private function permissions(AiRun $run): array
    {
        if ($run->purpose === AgentRunPurpose::Plan) {
            return ['contents' => 'read', 'pull_requests' => 'read', 'metadata' => 'read'];
        }

        if ($run->agentKind() === AgentKind::CodeReview) {
            return ['contents' => 'read', 'pull_requests' => 'write', 'metadata' => 'read'];
        }

        return GitHubAppClient::RUN_PERMISSIONS;
    }
}
