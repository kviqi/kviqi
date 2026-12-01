<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Helpers\BroadcastProjectNoteChange;
use App\Actions\Shared\Data\ToggleReactionData;
use App\Actions\Shared\Helpers\ToggleSingleReaction;
use App\Models\ProjectNote;
use App\Models\User;

class ToggleProjectNoteReaction
{
    public function __construct(
        private readonly ToggleSingleReaction $toggleSingleReaction,
        private readonly BroadcastProjectNoteChange $broadcast,
    ) {}

    /** React to a note, as on task comments: one reaction each. */
    public function handle(User $user, ProjectNote $note, ToggleReactionData $data): void
    {
        $this->toggleSingleReaction->handle($note->reactions(), $user, $data->emoji);
        $this->broadcast->handle($user, $note);
    }
}
