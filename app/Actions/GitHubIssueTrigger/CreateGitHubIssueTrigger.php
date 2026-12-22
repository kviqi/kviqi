<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\GitHubIssueTrigger\Data\CreatedGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\CreateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Helpers\ResolveGitHubIssueTriggerTargets;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRepository;
use App\Models\GitHubIssueTrigger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateGitHubIssueTrigger
{
    public function __construct(
        private readonly ResolveGitHubIssueTriggerTargets $resolveTargets,
        private readonly GeneratePublicId $generatePublicId,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Map a GitHub issue label on a repository to a container and agent. If the repository does
     * not yet have a webhook secret, one is generated and returned this once so the admin can
     * paste it into GitHub.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, CreateGitHubIssueTriggerData $data): CreatedGitHubIssueTriggerData
    {
        $repository = $this->resolveTargets->repository($actor, $data->repository_public_id);
        $container = $this->resolveTargets->container($actor, $repository, $data->container_public_id);
        $agent = $this->resolveTargets->agent($actor, $data->agent_public_id);

        $generatedSecret = null;

        /** @var array{0: GitHubIssueTrigger, 1: AiRepository} $created */
        $created = DB::transaction(function () use ($actor, $repository, $container, $agent, $data, &$generatedSecret): array {
            /** @var AiRepository $lockedRepository */
            $lockedRepository = AiRepository::query()
                ->withoutGlobalScope('stack')
                ->whereKey($repository->id)
                ->lockForUpdate()
                ->firstOrFail();

            $label = $this->resolveTargets->ensureLabelAvailable($lockedRepository, $data->label);

            if (! $lockedRepository->hasWebhookSecret()) {
                $generatedSecret = AiRepository::newWebhookSecret();
                $lockedRepository->update(['webhook_secret' => $generatedSecret]);
            }

            $trigger = GitHubIssueTrigger::create([
                'public_id' => $this->generatePublicId->unique(
                    length: 10,
                    modelClass: GitHubIssueTrigger::class,
                    withoutGlobalScope: 'stack',
                ),
                'stack_id' => (int) $actor->stack_id,
                'repository_id' => $lockedRepository->id,
                'container_id' => $container->id,
                'agent_id' => $agent->id,
                'created_by' => $actor->id,
                'label' => $label,
                'label_normalized' => GitHubIssueTrigger::normalizeLabel($label),
                'max_runs_per_hour' => $data->max_runs_per_hour,
                'enabled' => $data->enabled,
            ]);

            return [$trigger, $lockedRepository];
        });

        [$trigger, $lockedRepository] = $created;

        $trigger->setRelations([
            'repository' => $lockedRepository,
            'container' => $container,
            'agent' => $agent,
        ]);

        $this->broadcastStackChange->forStackId((int) $actor->stack_id, 'github_issue_trigger', $trigger->public_id);

        return new CreatedGitHubIssueTriggerData(
            trigger: GitHubIssueTriggerData::fromModel($trigger),
            webhook_url: $lockedRepository->webhookUrl(),
            webhook_secret: $generatedSecret,
        );
    }
}
