<?php

namespace App\Actions\Routine\Helpers;

use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;

/**
 * A routine checked as its owner, ready to run: its agent (with its `user`), its scope, and
 * where its answer goes, a chat or a task; null `deliverTo` is the owner's inbox.
 */
final readonly class ResolvedRoutine
{
    public function __construct(
        public User $owner,
        public AiAgent $agent,
        public ?Container $scope,
        public Conversation|Task|null $deliverTo,
    ) {}
}
