<?php

namespace App\Policies;

use App\Models\Todo;
use App\Models\User;

class TodoPolicy
{
    /**
     * A stack member may list their personal todos.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Only the owning user may view a personal todo.
     */
    public function view(User $user, Todo $todo): bool
    {
        return (int) $todo->user_id === (int) $user->id;
    }

    /**
     * Any stack member may create personal todos.
     */
    public function create(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Only the owning user may update a personal todo.
     */
    public function update(User $user, Todo $todo): bool
    {
        return (int) $todo->user_id === (int) $user->id;
    }

    /**
     * Only the owning user may delete a personal todo.
     */
    public function delete(User $user, Todo $todo): bool
    {
        return (int) $todo->user_id === (int) $user->id;
    }
}
