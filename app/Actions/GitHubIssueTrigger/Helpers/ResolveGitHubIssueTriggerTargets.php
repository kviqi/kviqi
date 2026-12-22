<?php

namespace App\Actions\GitHubIssueTrigger\Helpers;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Actions\Repository\Helpers\ResolveTaskRepository;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\Container;
use App\Models\GitHubIssueTrigger;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveGitHubIssueTriggerTargets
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
     * Resolve an open container accessible to the actor and linked to the given repository.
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
                'agent_public_id' => ['Code review agents cannot be assigned to new issues. Pick a coding or general agent.'],
            ]);
        }

        return $agent;
    }

    /**
     * Ensure no other trigger on the same repository already listens for this label (case-insensitive).
     *
     * @throws ValidationException
     */
    public function ensureLabelAvailable(AiRepository $repository, string $label, ?int $ignoreTriggerId = null): string
    {
        $trimmed = trim($label);
        $normalized = GitHubIssueTrigger::normalizeLabel($trimmed);

        $exists = GitHubIssueTrigger::query()
            ->withoutGlobalScope('stack')
            ->where('repository_id', $repository->id)
            ->where('label_normalized', $normalized)
            ->when($ignoreTriggerId !== null, fn ($query) => $query->where('id', '!=', $ignoreTriggerId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'label' => ['A trigger for this label already exists on this repository.'],
            ]);
        }

        return $trimmed;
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
