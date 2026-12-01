<?php

namespace App\Policies;

use App\Models\ProjectFile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * A file follows its project: whoever can see the project sees, downloads, renames and adds
 * versions of its files. The uploader, the person an agent saved it for, and stack admins delete
 * them, as with comments.
 */
class ProjectFilePolicy
{
    public function view(User $user, ProjectFile $file): bool
    {
        return Gate::forUser($user)->allows('view', $file->container);
    }

    public function update(User $user, ProjectFile $file): bool
    {
        return $this->view($user, $file);
    }

    public function delete(User $user, ProjectFile $file): bool
    {
        return $this->view($user, $file) && $file->isDeletableBy($user);
    }
}
