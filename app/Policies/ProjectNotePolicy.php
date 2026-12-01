<?php

namespace App\Policies;

use App\Models\ProjectNote;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ProjectNotePolicy
{
    /** Only the author changes a note's text. */
    public function update(User $user, ProjectNote $note): bool
    {
        return (int) $note->user_id === (int) $user->id;
    }

    /** The author, or a stack admin of the note's stack, takes a note down. */
    public function delete(User $user, ProjectNote $note): bool
    {
        return $this->update($user, $note)
            || ($user->isStackAdmin() && (int) $note->container->stack_id === (int) $user->stack_id);
    }

    /** Anyone who may change the project pins or unpins a note: today, anyone on its stack. */
    public function pin(User $user, ProjectNote $note): bool
    {
        return Gate::forUser($user)->allows('update', $note->container);
    }
}
