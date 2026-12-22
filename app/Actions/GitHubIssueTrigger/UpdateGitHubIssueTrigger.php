<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\UpdateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Helpers\ResolveGitHubIssueTriggerTargets;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\GitHubIssueTrigger;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateGitHubIssueTrigger
{
    public function __construct(
        private readonly ResolveGitHubIssueTriggerTargets $resolveTargets,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Update a repository's GitHub issue label trigger. Updates `created_by` to the editing admin
     * so triggered runs act on behalf of whoever chose the current agent and container.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, GitHubIssueTrigger $trigger, UpdateGitHubIssueTriggerData $data): GitHubIssueTriggerData
    {
        $trigger->loadMissing('repository');
        $repository = $trigger->repository;
        $container = $this->resolveTargets->container($actor, $repository, $data->container_public_id);
        $agent = $this->resolveTargets->agent($actor, $data->agent_public_id);
        $label = $this->resolveTargets->ensureLabelAvailable($repository, $data->label, $trigger->id);

        $trigger->update([
            'container_id' => $container->id,
            'agent_id' => $agent->id,
            'created_by' => $actor->id,
            'label' => $label,
            'label_normalized' => GitHubIssueTrigger::normalizeLabel($label),
            'max_runs_per_hour' => $data->max_runs_per_hour,
            'enabled' => $data->enabled,
        ]);

        $trigger->setRelations([
            'repository' => $repository,
            'container' => $container,
            'agent' => $agent,
        ]);

        $this->broadcastStackChange->forStackId((int) $trigger->stack_id, 'github_issue_trigger', $trigger->public_id);

        return GitHubIssueTriggerData::fromModel($trigger);
    }
}
