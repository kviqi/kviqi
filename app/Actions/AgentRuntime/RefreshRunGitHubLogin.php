<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\RunGitHubData;
use App\Actions\AgentRuntime\Helpers\IssueRunGitHubLogin;
use App\Actions\GitHub\Helpers\GitHubAppUnavailable;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use Illuminate\Validation\ValidationException;

class RefreshRunGitHubLogin
{
    public function __construct(private readonly IssueRunGitHubLogin $issueRunGitHubLogin) {}

    /**
     * A fresh GitHub App login for a run this runtime is working on, asked for just before it
     * pushes or posts a review, as the one from the claim lasts an hour. Never a fallback: when the
     * run no longer gets an app login (the app was disconnected or uninstalled), it fails.
     *
     * @throws ValidationException
     */
    public function handle(AiRuntime $runtime, string $attemptPublicId): RunGitHubData
    {
        $attempt = AiRunAttempt::query()
            ->with('run')
            ->where('public_id', $attemptPublicId)
            ->where('runtime_id', $runtime->id)
            ->whereNull('finished_at')
            ->first();

        if ($attempt === null) {
            throw ValidationException::withMessages([
                'attempt' => [__('This run has ended or belongs to another machine.')],
            ]);
        }

        try {
            $login = $this->issueRunGitHubLogin->handle($runtime, $attempt->run);
        } catch (GitHubAppUnavailable $unavailable) {
            throw ValidationException::withMessages(['attempt' => [$unavailable->getMessage()]]);
        }

        if ($login === null) {
            throw ValidationException::withMessages([
                'attempt' => [__('The stack no longer has a kviqi GitHub App, so this run can\'t push as it.')],
            ]);
        }

        return $login;
    }
}
