<?php

namespace App\Policies;

use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * A user may list tasks; membership scoping in the action handles visibility.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * A user may view a task when they can see its main container or a secondary container.
     * Stack admins may view any task in their stack. Platform admins bypass via Gate::before.
     */
    public function view(User $user, Task $task): bool
    {
        return app(ResolveTaskViewContainer::class)->find($task, $user) !== null;
    }

    /**
     * Any authenticated stack member may create tasks (container access validated in the action).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * A user may update a task when they can view it.
     */
    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * A user may delete a task when they can view it, unless their role can't delete tasks.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->canDeleteTasks() && $this->view($user, $task);
    }

    /**
     * A user may change a task's status when they can view it.
     */
    public function changeStatus(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * A user may reorder a task when they can view it.
     */
    public function reorder(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * A user may view the activity log if they can see the task.
     */
    public function viewActivity(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }
}
