<?php

namespace App\Http\Controllers\Api;

use App\Actions\GitHubCiTrigger\HandleGitHubCiFailureWebhook;
use App\Actions\GitHubIssueTrigger\CreateGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\Data\CreatedGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\CreateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerEventData;
use App\Actions\GitHubIssueTrigger\Data\RepositoryWebhookSecretData;
use App\Actions\GitHubIssueTrigger\Data\UpdateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\DeleteGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\HandleGitHubIssueWebhook;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggerEvents;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggers;
use App\Actions\GitHubIssueTrigger\RotateRepositoryWebhookSecret;
use App\Actions\GitHubIssueTrigger\UpdateGitHubIssueTrigger;
use App\Http\Controllers\Controller;
use App\Models\AiRepository;
use App\Models\GitHubIssueTrigger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class GitHubIssueTriggerController extends Controller
{
    public function __construct(
        private readonly ListGitHubIssueTriggers $listTriggers,
        private readonly ListGitHubIssueTriggerEvents $listEvents,
        private readonly CreateGitHubIssueTrigger $createTrigger,
        private readonly UpdateGitHubIssueTrigger $updateTrigger,
        private readonly DeleteGitHubIssueTrigger $deleteTrigger,
        private readonly RotateRepositoryWebhookSecret $rotateSecret,
        private readonly HandleGitHubIssueWebhook $handleWebhook,
        private readonly HandleGitHubCiFailureWebhook $handleCiWebhook,
    ) {}

    /**
     * List the stack's GitHub issue label triggers.
     *
     * @return Collection<int, GitHubIssueTriggerData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', GitHubIssueTrigger::class);

        return $this->listTriggers->handle($request->user());
    }

    /** Create a GitHub issue label trigger. */
    public function store(CreateGitHubIssueTriggerData $data, Request $request): CreatedGitHubIssueTriggerData
    {
        Gate::authorize('create', GitHubIssueTrigger::class);

        return $this->createTrigger->handle($request->user(), $data);
    }

    /** Update a GitHub issue label trigger. */
    public function update(UpdateGitHubIssueTriggerData $data, GitHubIssueTrigger $trigger, Request $request): GitHubIssueTriggerData
    {
        Gate::authorize('update', $trigger);

        return $this->updateTrigger->handle($request->user(), $trigger, $data);
    }

    /** Delete a GitHub issue label trigger. */
    public function destroy(GitHubIssueTrigger $trigger): Response
    {
        Gate::authorize('delete', $trigger);

        $this->deleteTrigger->handle($trigger);

        return response()->noContent();
    }

    /**
     * List recent webhook deliveries handled by a trigger.
     *
     * @return Collection<int, GitHubIssueTriggerEventData>
     */
    public function events(GitHubIssueTrigger $trigger): Collection
    {
        Gate::authorize('view', $trigger);

        return $this->listEvents->forTrigger($trigger);
    }

    /** Generate a fresh webhook secret for a repository. */
    public function rotateSecret(AiRepository $repository): RepositoryWebhookSecretData
    {
        Gate::authorize('update', $repository);

        return $this->rotateSecret->handle($repository);
    }

    /**
     * Receive a GitHub repository webhook delivery. Authenticated solely by `X-Hub-Signature-256`
     * against the repository's webhook secret; never uses Sanctum.
     */
    public function webhook(Request $request, string $repositoryPublicId): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Hub-Signature-256');
        $repository = $this->handleWebhook->verifyAndFindRepository($repositoryPublicId, $rawBody, is_string($signature) ? $signature : null);

        if ($repository === null) {
            return response()->json(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'invalid_payload'], 400);
        }

        $eventName = is_string($request->header('X-GitHub-Event')) ? $request->header('X-GitHub-Event') : '';
        $deliveryId = is_string($request->header('X-GitHub-Delivery')) ? $request->header('X-GitHub-Delivery') : null;

        if (mb_strtolower(trim($eventName)) === 'workflow_run') {
            $result = $this->handleCiWebhook->handle($repository, $eventName, $payload, $deliveryId);

            return response()->json($result->toArray());
        }

        $result = $this->handleWebhook->handle($repository, $eventName, $payload, $deliveryId);

        return response()->json($result->toArray());
    }
}
