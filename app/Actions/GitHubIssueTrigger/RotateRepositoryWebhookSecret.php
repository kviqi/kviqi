<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\GitHubIssueTrigger\Data\RepositoryWebhookSecretData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiRepository;

class RotateRepositoryWebhookSecret
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Generate a fresh GitHub webhook secret for the repository, replacing any previous secret.
     * The plaintext secret is returned this once so the admin can update GitHub.
     */
    public function handle(AiRepository $repository): RepositoryWebhookSecretData
    {
        $secret = AiRepository::newWebhookSecret();

        $repository->update(['webhook_secret' => $secret]);

        $this->broadcastStackChange->forStackId((int) $repository->stack_id, 'github_issue_trigger', $repository->public_id);

        return new RepositoryWebhookSecretData(
            repository_public_id: $repository->public_id,
            repository_name: $repository->name,
            webhook_url: $repository->webhookUrl(),
            webhook_secret: $secret,
        );
    }
}
