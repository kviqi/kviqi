<?php

namespace App\Actions\ProjectNote\Helpers;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\ProjectNote;
use App\Models\User;

class BroadcastProjectNoteChange
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /** Tell everyone on the stack a note changed, so open boards and overviews reload it. */
    public function handle(User $actor, ProjectNote $note): void
    {
        $this->broadcastStackChange->forUser($actor, 'note', $note->public_id, [
            'container_public_id' => $note->loadMissing('container')->container->public_id,
        ]);
    }
}
