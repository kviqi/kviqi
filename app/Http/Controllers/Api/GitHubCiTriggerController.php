<?php

namespace App\Http\Controllers\Api;

use App\Actions\GitHubCiTrigger\CreateGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\Data\CreatedGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\CreateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerEventData;
use App\Actions\GitHubCiTrigger\Data\UpdateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\DeleteGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggerEvents;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggers;
use App\Actions\GitHubCiTrigger\UpdateGitHubCiTrigger;
use App\Http\Controllers\Controller;
use App\Models\GitHubCiTrigger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class GitHubCiTriggerController extends Controller
{
    public function __construct(
        private readonly ListGitHubCiTriggers $listTriggers,
        private readonly ListGitHubCiTriggerEvents $listEvents,
        private readonly CreateGitHubCiTrigger $createTrigger,
        private readonly UpdateGitHubCiTrigger $updateTrigger,
        private readonly DeleteGitHubCiTrigger $deleteTrigger,
    ) {}

    /**
     * List the stack's GitHub CI failure triggers.
     *
     * @return Collection<int, GitHubCiTriggerData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', GitHubCiTrigger::class);

        return $this->listTriggers->handle($request->user());
    }

    /** Create a GitHub CI failure trigger. */
    public function store(CreateGitHubCiTriggerData $data, Request $request): CreatedGitHubCiTriggerData
    {
        Gate::authorize('create', GitHubCiTrigger::class);

        return $this->createTrigger->handle($request->user(), $data);
    }

    /** Update a GitHub CI failure trigger. */
    public function update(UpdateGitHubCiTriggerData $data, GitHubCiTrigger $trigger, Request $request): GitHubCiTriggerData
    {
        Gate::authorize('update', $trigger);

        return $this->updateTrigger->handle($request->user(), $trigger, $data);
    }

    /** Delete a GitHub CI failure trigger. */
    public function destroy(GitHubCiTrigger $trigger): Response
    {
        Gate::authorize('delete', $trigger);

        $this->deleteTrigger->handle($trigger);

        return response()->noContent();
    }

    /**
     * List recent webhook deliveries handled by a CI failure trigger.
     *
     * @return Collection<int, GitHubCiTriggerEventData>
     */
    public function events(GitHubCiTrigger $trigger): Collection
    {
        Gate::authorize('view', $trigger);

        return $this->listEvents->forTrigger($trigger);
    }
}
