<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\GitHubIssueTrigger\Data\GitHubIssueWebhookResultData;
use App\Actions\GitHubIssueTrigger\Helpers\ResolveGitHubIssueTriggerTargets;
use App\Actions\GitHubIssueTrigger\Helpers\VerifyGitHubWebhookSignature;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Helpers\GenerateTaskPublicId;
use App\Actions\Task\Helpers\TaskActivityActor;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\AgentKind;
use App\Enums\GitHubIssueTriggerOutcome;
use App\Enums\TaskType;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\Container;
use App\Models\GitHubIssueTrigger;
use App\Models\GitHubIssueTriggerEvent;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HandleGitHubIssueWebhook
{
    public function __construct(
        private readonly VerifyGitHubWebhookSignature $verifySignature,
        private readonly ResolveGitHubIssueTriggerTargets $resolveTargets,
        private readonly ContainerViewer $containerViewer,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly EnsureContainerNotDoneTaskLimit $ensureContainerNotDoneTaskLimit,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly GenerateTaskPublicId $generateTaskPublicId,
        private readonly TaskActivityActor $taskActivityActor,
        private readonly QueueAgentRun $queueAgentRun,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Find the repository for a webhook URL and verify its HMAC-SHA256 signature against the raw
     * body. Returns null when the repository doesn't exist, has no secret, or the signature fails.
     */
    public function verifyAndFindRepository(string $repositoryPublicId, string $rawBody, ?string $signatureHeader): ?AiRepository
    {
        $repository = AiRepository::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $repositoryPublicId)
            ->first();

        if ($repository === null) {
            return null;
        }

        if (! $this->verifySignature->handle($rawBody, $signatureHeader, $repository->webhook_secret)) {
            return null;
        }

        return $repository;
    }

    /**
     * Handle a verified GitHub webhook delivery for a repository. When an open GitHub issue gets a
     * label matching a configured trigger, creates a task in the trigger's container, assigns the
     * configured agent, and starts a work run immediately (no planning step), enforcing per-issue
     * dedupe and an hourly rate limit.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(
        AiRepository $repository,
        string $eventName,
        array $payload,
        ?string $deliveryId = null,
    ): GitHubIssueWebhookResultData {
        $normalizedEvent = mb_strtolower(trim($eventName));

        if ($normalizedEvent === 'ping') {
            return new GitHubIssueWebhookResultData(ok: true, status: 'pong');
        }

        if ($normalizedEvent !== 'issues') {
            return new GitHubIssueWebhookResultData(ok: true, status: 'ignored');
        }

        $repoFullName = $payload['repository']['full_name'] ?? null;

        if (is_string($repoFullName) && mb_strtolower(trim($repoFullName)) !== mb_strtolower($repository->name)) {
            return new GitHubIssueWebhookResultData(ok: true, status: 'ignored', reason: 'repository_mismatch');
        }

        if (($payload['action'] ?? null) !== 'labeled') {
            return new GitHubIssueWebhookResultData(ok: true, status: 'ignored');
        }

        $issue = $this->extractOpenIssue($payload);
        $labelName = is_array($payload['label'] ?? null) ? ($payload['label']['name'] ?? null) : null;

        if ($issue === null || ! is_string($labelName) || trim($labelName) === '') {
            return new GitHubIssueWebhookResultData(ok: true, status: 'ignored');
        }

        $trigger = GitHubIssueTrigger::query()
            ->withoutGlobalScope('stack')
            ->where('repository_id', $repository->id)
            ->where('label_normalized', GitHubIssueTrigger::normalizeLabel($labelName))
            ->first();

        if ($trigger === null) {
            return new GitHubIssueWebhookResultData(ok: true, status: 'ignored');
        }

        return $this->fireTrigger($repository, $trigger, $issue, trim($labelName), $deliveryId);
    }

    /**
     * @param  array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}  $issue
     */
    private function fireTrigger(
        AiRepository $repository,
        GitHubIssueTrigger $trigger,
        array $issue,
        string $labelName,
        ?string $deliveryId,
    ): GitHubIssueWebhookResultData {
        try {
            $result = DB::transaction(function () use ($repository, $trigger, $issue, $labelName, $deliveryId): GitHubIssueWebhookResultData {
                /** @var GitHubIssueTrigger|null $locked */
                $locked = GitHubIssueTrigger::query()
                    ->withoutGlobalScope('stack')
                    ->whereKey($trigger->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    $locked === null
                    || (int) $locked->repository_id !== (int) $repository->id
                    || $locked->label_normalized !== GitHubIssueTrigger::normalizeLabel($labelName)
                ) {
                    return new GitHubIssueWebhookResultData(ok: true, status: 'ignored');
                }

                if (! $locked->enabled) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedDisabled,
                        'Trigger is paused.',
                    );
                }

                $dedupeKey = GitHubIssueTriggerEvent::dedupeKey($locked->id, $issue['id']);

                if ($this->alreadyStarted($dedupeKey)) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedDuplicate,
                        "Issue #{$issue['number']} already started a run.",
                    );
                }

                if ($this->isRateLimited($locked)) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedRateLimited,
                        "Rate limit reached ({$locked->max_runs_per_hour} runs per hour).",
                    );
                }

                $requester = $this->resolveRequester($locked);

                if ($requester === null) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedAgentUnavailable,
                        'The person who configured this trigger can no longer start agents.',
                    );
                }

                $agent = $this->resolveAgent($locked, $requester);

                if ($agent === null) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedAgentUnavailable,
                        'The configured agent is no longer active or available.',
                    );
                }

                [$container, $status, $containerError] = $this->resolveContainerAndStatus($locked, $repository, $requester);

                if ($container === null || $status === null) {
                    return $this->recordSkip(
                        $locked,
                        $repository,
                        $issue,
                        $labelName,
                        $deliveryId,
                        GitHubIssueTriggerOutcome::SkippedContainerUnavailable,
                        $containerError ?? 'The configured container is unavailable.',
                    );
                }

                $event = GitHubIssueTriggerEvent::create([
                    'stack_id' => $locked->stack_id,
                    'trigger_id' => $locked->id,
                    'repository_id' => $repository->id,
                    'github_delivery_id' => $deliveryId === null ? null : Str::limit($deliveryId, 100, ''),
                    'github_issue_id' => $issue['id'],
                    'github_issue_number' => $issue['number'],
                    'github_issue_url' => Str::limit($issue['html_url'], 500, ''),
                    'github_issue_title' => Str::limit($issue['title'], 255, ''),
                    'label' => Str::limit($labelName, 100, ''),
                    'outcome' => GitHubIssueTriggerOutcome::Started,
                    'dedupe_key' => $dedupeKey,
                ]);

                $sortOrder = $this->placements->nextMainTaskSortOrder($container->id, $status->id);

                /** @var Task $task */
                $task = $this->taskActivityActor->actingAs(
                    $requester,
                    null,
                    fn (): Task => Task::create([
                        'public_id' => $this->generateTaskPublicId->handle(),
                        'container_id' => $container->id,
                        'status_id' => $status->id,
                        'type' => TaskType::Task->value,
                        'title' => $this->taskTitle($issue),
                        'description' => $this->taskDescription($repository, $issue),
                        'sort_order' => $sortOrder,
                    ]),
                );

                $task->assignees()->sync([$agent->user_id]);

                $run = $this->queueAgentRun->onTask($requester, $agent, $task, $this->runPrompt($agent, $issue));

                $event->update([
                    'task_id' => $task->id,
                    'run_id' => $run->id,
                ]);

                return new GitHubIssueWebhookResultData(
                    ok: true,
                    status: 'started',
                    outcome: GitHubIssueTriggerOutcome::Started,
                    task_public_id: $task->public_id,
                    run_public_id: $run->public_id,
                );
            });
        } catch (UniqueConstraintViolationException) {
            $result = $this->recordSkip(
                $trigger,
                $repository,
                $issue,
                $labelName,
                $deliveryId,
                GitHubIssueTriggerOutcome::SkippedDuplicate,
                "Issue #{$issue['number']} already started a run.",
            );
        }

        if ($result->status !== 'ignored') {
            $this->broadcastStackChange->forStackId((int) $repository->stack_id, 'github_issue_trigger', $trigger->public_id);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}|null
     */
    private function extractOpenIssue(array $payload): ?array
    {
        $issue = $payload['issue'] ?? null;

        if (! is_array($issue) || array_key_exists('pull_request', $issue)) {
            return null;
        }

        if (($issue['state'] ?? 'open') !== 'open') {
            return null;
        }

        $id = $issue['id'] ?? null;
        $number = $issue['number'] ?? null;
        $title = $issue['title'] ?? null;
        $htmlUrl = $issue['html_url'] ?? null;

        if (! is_int($id) || $id <= 0 || ! is_int($number) || $number <= 0 || ! is_string($title) || ! is_string($htmlUrl) || trim($htmlUrl) === '') {
            return null;
        }

        $body = is_string($issue['body'] ?? null) ? trim($issue['body']) : '';
        $author = is_array($issue['user'] ?? null) && is_string($issue['user']['login'] ?? null)
            ? trim($issue['user']['login'])
            : null;

        return [
            'id' => $id,
            'number' => $number,
            'title' => trim($title),
            'body' => $body,
            'html_url' => trim($htmlUrl),
            'author' => $author !== '' ? $author : null,
        ];
    }

    private function alreadyStarted(string $dedupeKey): bool
    {
        return GitHubIssueTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('dedupe_key', $dedupeKey)
            ->exists();
    }

    private function isRateLimited(GitHubIssueTrigger $trigger): bool
    {
        $startedLastHour = GitHubIssueTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('trigger_id', $trigger->id)
            ->where('outcome', GitHubIssueTriggerOutcome::Started->value)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        return $startedLastHour >= $trigger->max_runs_per_hour;
    }

    private function resolveRequester(GitHubIssueTrigger $trigger): ?User
    {
        if ($trigger->created_by === null) {
            return null;
        }

        $requester = User::query()->find($trigger->created_by);

        if ($requester === null || ! $requester->isPerson() || (int) $requester->stack_id !== (int) $trigger->stack_id || ! $requester->canStartSharedAgents()) {
            return null;
        }

        return $requester;
    }

    private function resolveAgent(GitHubIssueTrigger $trigger, User $requester): ?AiAgent
    {
        $agent = AiAgent::query()
            ->withoutGlobalScope('stack')
            ->with(['user', 'runtime' => fn ($runtime) => $runtime->withoutGlobalScopes()])
            ->whereKey($trigger->agent_id)
            ->first();

        if ($agent === null || $agent->kind === AgentKind::CodeReview || ! $agent->isUsableBy($requester)) {
            return null;
        }

        return $agent;
    }

    /**
     * @return array{0: Container|null, 1: Status|null, 2: string|null}
     */
    private function resolveContainerAndStatus(GitHubIssueTrigger $trigger, AiRepository $repository, User $requester): array
    {
        $container = Container::query()
            ->withoutGlobalScope('stack')
            ->with('statusSet.statuses')
            ->where('stack_id', $trigger->stack_id)
            ->whereKey($trigger->container_id)
            ->first();

        if ($container === null) {
            return [null, null, 'The configured container no longer exists.'];
        }

        if (! $this->containerViewer->allows($requester, $container)) {
            return [null, null, 'The trigger owner can no longer access the configured container.'];
        }

        if (! $this->resolveTargets->isContainerLinkedToRepository($container, $repository)) {
            return [null, null, 'The configured container is no longer linked to this repository.'];
        }

        try {
            $this->ensureContainerAcceptsNewTasks->handle($container);
            $status = $this->placements->resolveStatus($container, null);
            $this->ensureContainerNotDoneTaskLimit->handle($container, $status);
        } catch (ValidationException $invalid) {
            $message = (string) collect($invalid->errors())->flatten()->first();

            return [null, null, Str::limit($message !== '' ? $message : 'The configured container cannot accept new tasks.', 255, '')];
        }

        return [$container, $status, null];
    }

    /**
     * @param  array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}  $issue
     */
    private function recordSkip(
        GitHubIssueTrigger $trigger,
        AiRepository $repository,
        array $issue,
        string $labelName,
        ?string $deliveryId,
        GitHubIssueTriggerOutcome $outcome,
        string $reason,
    ): GitHubIssueWebhookResultData {
        GitHubIssueTriggerEvent::create([
            'stack_id' => $trigger->stack_id,
            'trigger_id' => $trigger->id,
            'repository_id' => $repository->id,
            'github_delivery_id' => $deliveryId === null ? null : Str::limit($deliveryId, 100, ''),
            'github_issue_id' => $issue['id'],
            'github_issue_number' => $issue['number'],
            'github_issue_url' => Str::limit($issue['html_url'], 500, ''),
            'github_issue_title' => Str::limit($issue['title'], 255, ''),
            'label' => Str::limit($labelName, 100, ''),
            'outcome' => $outcome,
            'dedupe_key' => null,
            'reason' => Str::limit($reason, 255, ''),
        ]);

        return new GitHubIssueWebhookResultData(
            ok: true,
            status: 'skipped',
            outcome: $outcome,
            reason: $reason,
        );
    }

    /**
     * @param  array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}  $issue
     */
    private function taskTitle(array $issue): string
    {
        $title = $issue['title'] !== '' ? $issue['title'] : "GitHub issue #{$issue['number']}";

        return Str::limit($title, 255, '');
    }

    /**
     * @param  array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}  $issue
     */
    private function taskDescription(AiRepository $repository, array $issue): string
    {
        $meta = "GitHub issue: {$issue['html_url']}";
        $meta .= "\nRepository: {$repository->name} (#{$issue['number']})";

        if ($issue['author'] !== null) {
            $meta .= "\nOpened by: @{$issue['author']}";
        }

        if ($issue['body'] === '') {
            return $meta;
        }

        return $meta."\n\n---\n\n".$issue['body'];
    }

    /**
     * @param  array{id: int, number: int, title: string, body: string, html_url: string, author: string|null}  $issue
     */
    private function runPrompt(AiAgent $agent, array $issue): string
    {
        $note = "This task was created from GitHub issue #{$issue['number']} ({$issue['html_url']}).";

        if ($agent->kind === AgentKind::Coding) {
            $note .= " Reference \"Closes #{$issue['number']}\" in the pull request description.";
        }

        return $agent->kind->assignmentPrompt()."\n\n".$note;
    }
}
