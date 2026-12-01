<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Helpers\BroadcastProjectNoteChange;
use App\Models\ProjectNote;
use App\Models\User;

class DeleteProjectNote
{
    public function __construct(
        private readonly BroadcastProjectNoteChange $broadcast,
    ) {}

    /** Take a note off the board. It is soft-deleted. */
    public function handle(User $actor, ProjectNote $note): void
    {
        $note->delete();
        $this->broadcast->handle($actor, $note);
    }
}
