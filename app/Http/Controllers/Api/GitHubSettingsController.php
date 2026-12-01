<?php

namespace App\Http\Controllers\Api;

use App\Actions\GitHub\ClearGitHubToken;
use App\Actions\GitHub\Data\GitHubSettingsData;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\GetGitHubSettings;
use App\Actions\GitHub\SetGitHubToken;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GitHubSettingsController extends Controller
{
    public function __construct(
        private readonly GetGitHubSettings $getGitHubSettings,
        private readonly SetGitHubToken $setGitHubToken,
        private readonly ClearGitHubToken $clearGitHubToken,
    ) {}

    /** Return whether the stack has a GitHub token. The token itself is never returned. */
    public function show(Request $request): GitHubSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->getGitHubSettings->handle($request->user());
    }

    /** Check and save the stack's GitHub read token. */
    public function update(UpdateGitHubTokenData $data, Request $request): GitHubSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->setGitHubToken->handle($request->user(), $data);
    }

    /** Remove the stack's GitHub read token. */
    public function destroy(Request $request): GitHubSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->clearGitHubToken->handle($request->user());
    }
}
