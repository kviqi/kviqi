<?php

namespace App\Actions\GitHubCiTrigger;

use App\Actions\GitHubCiTrigger\Data\CreatedGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\CreateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Helpers\ResolveGitHubCiTriggerTargets;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiRepository;
use App\Models\GitHubCiTrigger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateGitHubCiTrigger
{
    public function __construct(
        private readonly ResolveGitHubCiTriggerTargets $resolveTargets,
        private readonly GeneratePublicId $generatePublicId,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Configure a GitHub CI failure trigger for a repository branch (defaulting to the
     * repository's default branch). Generates the repository's webhook secret under a row lock
     * if none exists yet, returning it once.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, CreateGitHubCiTriggerData $data): CreatedGitHubCiTriggerData
    {
        $repository = $this->resolveTargets->repository($actor, $data->repository_public_id);
        $container = $this->resolveTargets->container($actor, $repository, $data->container_public_id);
        $agent = $this->resolveTargets->agent($actor, $data->agent_public_id);

        $generatedSecret = null;

        /** @var array{0: GitHubCiTrigger, 1: AiRepository} $created */
        $created = DB::transaction(function () use ($actor, $repository, $container, $agent, $data, &$generatedSecret): array {
            /** @var AiRepository $lockedRepository */
            $lockedRepository = AiRepository::query()
                ->withoutGlobalScope('stack')
                ->whereKey($repository->id)
                ->lockForUpdate()
                ->firstOrFail();

            $rule = $this->resolveTargets->ensureRuleAvailable(
                $lockedRepository,
                $data->branch,
                $data->workflow_name,
            );

            if (! $lockedRepository->hasWebhookSecret()) {
                $generatedSecret = AiRepository::newWebhookSecret();
                $lockedRepository->update(['webhook_secret' => $generatedSecret]);
            }

            $trigger = GitHubCiTrigger::create([
                'public_id' => $this->generatePublicId->unique(
                    length: 10,
                    modelClass: GitHubCiTrigger::class,
                    withoutGlobalScope: 'stack',
                ),
                'stack_id' => (int) $actor->stack_id,
                'repository_id' => $lockedRepository->id,
                'container_id' => $container->id,
                'agent_id' => $agent->id,
                'created_by' => $actor->id,
                'branch' => $rule['branch'],
                'workflow_name' => $rule['workflow_name'],
                'workflow_name_normalized' => $rule['workflow_name_normalized'],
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

        $this->broadcastStackChange->forStackId((int) $actor->stack_id, 'github_ci_trigger', $trigger->public_id);

        return new CreatedGitHubCiTriggerData(
            trigger: GitHubCiTriggerData::fromModel($trigger),
            webhook_url: $lockedRepository->webhookUrl(),
            webhook_secret: $generatedSecret,
        );
    }
}
