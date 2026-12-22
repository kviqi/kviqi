<?php

namespace App\Http\Controllers\Web;

use App\Actions\GitHub\ClearGitHubToken;
use App\Actions\GitHub\CompleteGitHubAppSetup;
use App\Actions\GitHub\Data\StartGitHubAppSetupData;
use App\Actions\GitHub\Data\UpdateGitHubTokenData;
use App\Actions\GitHub\DisconnectGitHubApp;
use App\Actions\GitHub\GetGitHubApp;
use App\Actions\GitHub\GetGitHubSettings;
use App\Actions\GitHub\SetGitHubToken;
use App\Actions\GitHub\StartGitHubAppSetup;
use App\Actions\Greptile\GetGreptileSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GitHubSettingsController extends Controller
{
    public function __construct(
        private readonly GetGitHubSettings $getGitHubSettings,
        private readonly SetGitHubToken $setGitHubToken,
        private readonly ClearGitHubToken $clearGitHubToken,
        private readonly GetGitHubApp $getGitHubApp,
        private readonly StartGitHubAppSetup $startGitHubAppSetup,
        private readonly CompleteGitHubAppSetup $completeGitHubAppSetup,
        private readonly DisconnectGitHubApp $disconnectGitHubApp,
        private readonly GetGreptileSettings $getGreptileSettings,
    ) {}

    /** Render the stack's GitHub settings. */
    public function edit(Request $request): Response
    {
        Gate::authorize('manage-stack-github');

        return Inertia::render('stack-settings/github', [
            'settings' => $this->getGitHubSettings->handle($request->user()),
            'greptile' => $this->getGreptileSettings->handle($request->user()),
            'app' => Inertia::defer(fn () => $this->getGitHubApp->handle($request->user())),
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

    /** Flash the manifest the browser posts to GitHub to make the stack's GitHub App. */
    public function startApp(StartGitHubAppSetupData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        Inertia::flash('github_app_manifest', $this->startGitHubAppSetup->handle($request->user(), $data)->toArray());

        return redirect()->back();
    }

    /** Where GitHub sends the admin back once the app is made. */
    public function completeApp(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        try {
            $this->completeGitHubAppSetup->handle($request->user(), $request->string('code')->toString(), $request->string('state')->toString());
            Inertia::flash('toast', ['type' => 'success', 'message' => __('GitHub App made. Now install it on your repositories.')]);
        } catch (ValidationException $invalid) {
            Inertia::flash('toast', ['type' => 'error', 'message' => (string) collect($invalid->errors())->flatten()->first()]);
        }

        return redirect()->route('github-settings.edit');
    }

    /** Forget the stack's GitHub App. */
    public function destroyApp(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        $this->disconnectGitHubApp->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('GitHub App disconnected.')]);

        return redirect()->back();
    }
}
