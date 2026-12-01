<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Data\UpdateProjectNoteData;
use App\Actions\ProjectNote\Helpers\BroadcastProjectNoteChange;
use App\Models\ProjectNote;
use App\Models\User;

class UpdateProjectNote
{
    public function __construct(
        private readonly BroadcastProjectNoteChange $broadcast,
    ) {}

    /** Change a note's text, and mark it edited when the text changed. */
    public function handle(User $actor, ProjectNote $note, UpdateProjectNoteData $data): ProjectNote
    {
        $body = trim($data->body);

        if ($body !== $note->body) {
            $note->update(['body' => $body, 'edited_at' => now()]);
            $this->broadcast->handle($actor, $note);
        }

        return $note;
    }
}
