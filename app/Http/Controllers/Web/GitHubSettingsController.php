<?php

namespace App\Http\Controllers\Web;

use App\Actions\GitHub\ClearGitHubToken;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\GetGitHubSettings;
use App\Actions\GitHub\SetGitHubToken;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GitHubSettingsController extends Controller
{
    public function __construct(
        private readonly GetGitHubSettings $getGitHubSettings,
        private readonly SetGitHubToken $setGitHubToken,
        private readonly ClearGitHubToken $clearGitHubToken,
    ) {}

    /** Render the stack's GitHub settings. */
    public function edit(Request $request): Response
    {
        Gate::authorize('manage-stack-github');

        return Inertia::render('stack-settings/github', [
            'settings' => $this->getGitHubSettings->handle($request->user()),
        ]);
    }

    /** Check and save the stack's GitHub read token. */
    public function update(UpdateGitHubTokenData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        $this->setGitHubToken->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('GitHub token saved.')]);

        return redirect()->back();
    }

    /** Remove the stack's GitHub read token. */
    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        $this->clearGitHubToken->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('GitHub token removed.')]);

        return redirect()->back();
    }
}
