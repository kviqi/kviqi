<?php

namespace App\Http\Controllers\Web;

use App\Actions\GitHubIssueTrigger\CreateGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\Data\CreateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\RepositoryWebhookSecretData;
use App\Actions\GitHubIssueTrigger\Data\UpdateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\DeleteGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\RotateRepositoryWebhookSecret;
use App\Actions\GitHubIssueTrigger\UpdateGitHubIssueTrigger;
use App\Http\Controllers\Controller;
use App\Models\AiRepository;
use App\Models\GitHubIssueTrigger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class GitHubIssueTriggerController extends Controller
{
    public function __construct(
        private readonly CreateGitHubIssueTrigger $createTrigger,
        private readonly UpdateGitHubIssueTrigger $updateTrigger,
        private readonly DeleteGitHubIssueTrigger $deleteTrigger,
        private readonly RotateRepositoryWebhookSecret $rotateSecret,
    ) {}

    /** Create a GitHub issue label trigger. */
    public function store(CreateGitHubIssueTriggerData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', GitHubIssueTrigger::class);

        $created = $this->createTrigger->handle($request->user(), $data);

        if ($created->webhook_secret !== null) {
            Inertia::flash('github_webhook_secret', (new RepositoryWebhookSecretData(
                repository_public_id: $created->trigger->repository_public_id,
                repository_name: $created->trigger->repository_name,
                webhook_url: $created->webhook_url,
                webhook_secret: $created->webhook_secret,
            ))->toArray());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Issue trigger added.')]);

        return redirect()->back();
    }

    /** Update a GitHub issue label trigger. */
    public function update(UpdateGitHubIssueTriggerData $data, GitHubIssueTrigger $trigger, Request $request): RedirectResponse
    {
        Gate::authorize('update', $trigger);

        $this->updateTrigger->handle($request->user(), $trigger, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Issue trigger saved.')]);

        return redirect()->back();
    }

    /** Delete a GitHub issue label trigger. */
    public function destroy(GitHubIssueTrigger $trigger): RedirectResponse
    {
        Gate::authorize('delete', $trigger);

        $this->deleteTrigger->handle($trigger);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Issue trigger removed.')]);

        return redirect()->back();
    }

    /** Generate a fresh webhook secret for a repository and flash it once. */
    public function rotateSecret(AiRepository $repository): RedirectResponse
    {
        Gate::authorize('update', $repository);

        $rotated = $this->rotateSecret->handle($repository);

        Inertia::flash('github_webhook_secret', $rotated->toArray());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Webhook secret rotated. Update it in GitHub.')]);

        return redirect()->back();
    }
}
