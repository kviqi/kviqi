<?php

namespace App\Http\Controllers\Web;

use App\Actions\GitHubCiTrigger\CreateGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\Data\CreateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\UpdateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\DeleteGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\UpdateGitHubCiTrigger;
use App\Actions\GitHubIssueTrigger\Data\RepositoryWebhookSecretData;
use App\Http\Controllers\Controller;
use App\Models\GitHubCiTrigger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class GitHubCiTriggerController extends Controller
{
    public function __construct(
        private readonly CreateGitHubCiTrigger $createTrigger,
        private readonly UpdateGitHubCiTrigger $updateTrigger,
        private readonly DeleteGitHubCiTrigger $deleteTrigger,
    ) {}

    /** Create a GitHub CI failure trigger. */
    public function store(CreateGitHubCiTriggerData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', GitHubCiTrigger::class);

        $created = $this->createTrigger->handle($request->user(), $data);

        if ($created->webhook_secret !== null) {
            Inertia::flash('github_webhook_secret', (new RepositoryWebhookSecretData(
                repository_public_id: $created->trigger->repository_public_id,
                repository_name: $created->trigger->repository_name,
                webhook_url: $created->webhook_url,
                webhook_secret: $created->webhook_secret,
            ))->toArray());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('CI failure trigger added.')]);

        return redirect()->back();
    }

    /** Update a GitHub CI failure trigger. */
    public function update(UpdateGitHubCiTriggerData $data, GitHubCiTrigger $trigger, Request $request): RedirectResponse
    {
        Gate::authorize('update', $trigger);

        $this->updateTrigger->handle($request->user(), $trigger, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('CI failure trigger saved.')]);

        return redirect()->back();
    }

    /** Delete a GitHub CI failure trigger. */
    public function destroy(GitHubCiTrigger $trigger): RedirectResponse
    {
        Gate::authorize('delete', $trigger);

        $this->deleteTrigger->handle($trigger);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('CI failure trigger removed.')]);

        return redirect()->back();
    }
}
