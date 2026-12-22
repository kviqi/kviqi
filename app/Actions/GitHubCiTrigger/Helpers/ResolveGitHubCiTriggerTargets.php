<?php

namespace App\Actions\GitHubCiTrigger\Helpers;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Actions\Repository\Helpers\ResolveTaskRepository;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\Container;
use App\Models\GitHubCiTrigger;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveGitHubCiTriggerTargets
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
        private readonly ResolveTaskRepository $resolveTaskRepository,
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
    ) {}

    /**
     * Resolve a repository belonging to the actor's stack.
     *
     * @throws ValidationException
     */
    public function repository(User $actor, string $repositoryPublicId): AiRepository
    {
        $repository = $this->findStackRepository->byPublicId((int) $actor->stack_id, $repositoryPublicId);

        if ($repository === null) {
            throw ValidationException::withMessages([
                'repository_public_id' => ['The selected repository is not in this stack.'],
            ]);
        }

        return $repository;
    }

    /**
     * Resolve an open container accessible to the actor whose resolved repository is `$repository`.
     *
     * @throws ValidationException
     */
    public function container(User $actor, AiRepository $repository, string $containerPublicId): Container
    {
        $container = $this->resolveAccessibleContainer->handle($actor, $containerPublicId);
        $this->ensureContainerAcceptsNewTasks->handle($container);

        if (! $this->isContainerLinkedToRepository($container, $repository)) {
            throw ValidationException::withMessages([
                'container_public_id' => ['The selected project or sprint must be linked to this repository.'],
            ]);
        }

        return $container;
    }

    /**
     * Resolve an active, usable non-review agent for the actor.
     *
     * @throws ValidationException
     */
    public function agent(User $actor, string $agentPublicId): AiAgent
    {
        $agent = AiAgent::query()
            ->usableBy($actor)
            ->where('public_id', $agentPublicId)
            ->with(['user', 'runtime' => fn ($runtime) => $runtime->withoutGlobalScopes()])
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['The selected agent is not available.'],
            ]);
        }

        if ($agent->kind === AgentKind::CodeReview) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['Code review agents cannot be assigned to CI failure bugs. Pick a coding or general agent.'],
            ]);
        }

        return $agent;
    }

    /**
     * Resolve branch (defaulting to the repository's default branch) and optional workflow name,
     * ensuring no duplicate trigger exists on `(repository, branch, workflow_name_normalized)`.
     *
     * @return array{branch: string, workflow_name: string|null, workflow_name_normalized: string}
     *
     * @throws ValidationException
     */
    public function ensureRuleAvailable(
        AiRepository $repository,
        ?string $branch,
        ?string $workflowName,
        ?int $ignoreTriggerId = null,
    ): array {
        $resolvedBranch = filled($branch) ? trim($branch) : $repository->default_branch;
        $trimmedWorkflow = filled($workflowName) ? trim($workflowName) : null;
        $normalizedWorkflow = GitHubCiTrigger::normalizeWorkflowName($trimmedWorkflow);

        $exists = GitHubCiTrigger::query()
            ->withoutGlobalScope('stack')
            ->where('repository_id', $repository->id)
            ->where('branch', $resolvedBranch)
            ->where('workflow_name_normalized', $normalizedWorkflow)
            ->when($ignoreTriggerId !== null, fn ($query) => $query->where('id', '!=', $ignoreTriggerId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'workflow_name' => ['A CI failure trigger for this branch and workflow already exists on this repository.'],
            ]);
        }

        return [
            'branch' => $resolvedBranch,
            'workflow_name' => $trimmedWorkflow,
            'workflow_name_normalized' => $normalizedWorkflow,
        ];
    }

    /**
     * Whether tasks created in `$container` resolve to `$repository` under `ResolveTaskRepository`.
     */
    public function isContainerLinkedToRepository(Container $container, AiRepository $repository): bool
    {
        $resolved = $this->resolveTaskRepository->forContainer($container);

        return $resolved !== null && (int) $resolved->id === (int) $repository->id;
    }
}
