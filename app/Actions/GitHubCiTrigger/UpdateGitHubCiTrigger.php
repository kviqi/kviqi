<?php

namespace App\Actions\GitHubCiTrigger;

use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\UpdateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Helpers\ResolveGitHubCiTriggerTargets;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiRepository;
use App\Models\GitHubCiTrigger;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateGitHubCiTrigger
{
    public function __construct(
        private readonly ResolveGitHubCiTriggerTargets $resolveTargets,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Update a repository's GitHub CI failure trigger under a repository row lock so concurrent
     * edits cannot collide on the unique `(repository, branch, workflow)` constraint.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, GitHubCiTrigger $trigger, UpdateGitHubCiTriggerData $data): GitHubCiTriggerData
    {
        $trigger->loadMissing('repository');
        $repository = $trigger->repository;
        $container = $this->resolveTargets->container($actor, $repository, $data->container_public_id);
        $agent = $this->resolveTargets->agent($actor, $data->agent_public_id);

        try {
            $lockedRepository = DB::transaction(function () use ($actor, $repository, $trigger, $container, $agent, $data): AiRepository {
                /** @var AiRepository $lockedRepo */
                $lockedRepo = AiRepository::query()
                    ->withoutGlobalScope('stack')
                    ->whereKey($repository->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $rule = $this->resolveTargets->ensureRuleAvailable(
                    $lockedRepo,
                    $data->branch,
                    $data->workflow_name,
                    $trigger->id,
                );

                $trigger->update([
                    'container_id' => $container->id,
                    'agent_id' => $agent->id,
                    'created_by' => $actor->id,
                    'branch' => $rule['branch'],
                    'workflow_name' => $rule['workflow_name'],
                    'workflow_name_normalized' => $rule['workflow_name_normalized'],
                    'max_runs_per_hour' => $data->max_runs_per_hour,
                    'enabled' => $data->enabled,
                ]);

                return $lockedRepo;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'workflow_name' => ['A CI failure trigger for this branch and workflow already exists on this repository.'],
            ]);
        }

        $trigger->setRelations([
            'repository' => $lockedRepository,
            'container' => $container,
            'agent' => $agent,
        ]);

        $this->broadcastStackChange->forStackId((int) $trigger->stack_id, 'github_ci_trigger', $trigger->public_id);

        return GitHubCiTriggerData::fromModel($trigger);
    }
}
