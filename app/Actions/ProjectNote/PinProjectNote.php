<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Data\PinProjectNoteData;
use App\Actions\ProjectNote\Helpers\BroadcastProjectNoteChange;
use App\Models\ProjectNote;
use App\Models\User;

class PinProjectNote
{
    public function __construct(
        private readonly BroadcastProjectNoteChange $broadcast,
    ) {}

    /** Pin a note to the top of the board, or unpin it. A note pinned again moves to the top. */
    public function handle(User $actor, ProjectNote $note, PinProjectNoteData $data): ProjectNote
    {
        $note->update(['pinned_at' => $data->pinned ? now() : null]);
        $this->broadcast->handle($actor, $note);

        return $note;
    }
}
