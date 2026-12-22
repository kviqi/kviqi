<?php

namespace App\Http\Controllers\Web;

use App\Actions\GitHub\GetGitHubSettings;
use App\Actions\GitHub\ListGitHubRepositories;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggerEvents;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggers;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggerEvents;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggers;
use App\Actions\Repository\CreateRepository;
use App\Actions\Repository\Data\LinkContainerRepositoryData;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Repository\DeleteRepository;
use App\Actions\Repository\LinkContainerRepository;
use App\Actions\Repository\ListRepositories;
use App\Actions\Repository\UnlinkContainerRepository;
use App\Actions\Repository\UpdateRepository;
use App\Http\Controllers\Controller;
use App\Models\AiRepository;
use App\Models\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RepositoryController extends Controller
{
    public function __construct(
        private readonly ListRepositories $listRepositories,
        private readonly ListGitHubIssueTriggers $listIssueTriggers,
        private readonly ListGitHubIssueTriggerEvents $listIssueTriggerEvents,
        private readonly ListGitHubCiTriggers $listCiTriggers,
        private readonly ListGitHubCiTriggerEvents $listCiTriggerEvents,
        private readonly GetGitHubSettings $getGitHubSettings,
        private readonly ListGitHubRepositories $listGitHubRepositories,
        private readonly CreateRepository $createRepository,
        private readonly UpdateRepository $updateRepository,
        private readonly DeleteRepository $deleteRepository,
        private readonly LinkContainerRepository $linkContainerRepository,
        private readonly UnlinkContainerRepository $unlinkContainerRepository,
    ) {}

    /** Render the stack's repositories. The add dialog loads `github_repositories` with a partial reload. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AiRepository::class);

        return Inertia::render('stack-settings/repositories', [
            'repositories' => $this->listRepositories->handle($request->user()),
            'issue_triggers' => $this->listIssueTriggers->handle($request->user()),
            'trigger_agents' => $this->listIssueTriggers->availableAgents($request->user()),
            'trigger_events' => $this->listIssueTriggerEvents->forStack($request->user()),
            'ci_triggers' => $this->listCiTriggers->handle($request->user()),
            'ci_trigger_events' => $this->listCiTriggerEvents->forStack($request->user()),
            'github' => $this->getGitHubSettings->handle($request->user()),
            'github_repositories' => Inertia::optional(fn (): array => $this->listGitHubRepositories->handle($request->user())),
        ]);
    }

    /** Add a repository to the stack. */
    public function store(UpsertRepositoryData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', AiRepository::class);

        $this->createRepository->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Repository added.')]);

        return redirect()->back();
    }

    /** Update a repository. */
    public function update(UpsertRepositoryData $data, AiRepository $repository): RedirectResponse
    {
        Gate::authorize('update', $repository);

        $this->updateRepository->handle($repository, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Repository saved.')]);

        return redirect()->back();
    }

    /** Delete a repository. */
    public function destroy(AiRepository $repository): RedirectResponse
    {
        Gate::authorize('delete', $repository);

        $this->deleteRepository->handle($repository);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Repository removed.')]);

        return redirect()->back();
    }

    /** Link a repository to a container. */
    public function link(LinkContainerRepositoryData $data, Container $container): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->linkContainerRepository->handle($container, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Repository linked.')]);

        return redirect()->back();
    }

    /** Remove a container's repository link. */
    public function unlink(Container $container): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->unlinkContainerRepository->handle($container);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Repository unlinked.')]);

        return redirect()->back();
    }
}
