<?php

namespace App\Actions\Repository;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiRepository;

class DeleteRepository
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a repository. Its container links go with it; pull requests on tasks stay, unlinked.
     */
    public function handle(AiRepository $repository): void
    {
        $stackId = $repository->stack_id;
        $publicId = $repository->public_id;

        $repository->delete();

        $this->broadcastStackChange->forStackId($stackId, 'repository', $publicId);
    }
}
