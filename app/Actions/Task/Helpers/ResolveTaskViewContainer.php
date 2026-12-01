<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ResolveTaskViewContainer
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * Pick the container to show a task in for this user.
     *
     * @throws ModelNotFoundException when the user can see none of them
     */
    public function handle(Task $task, User $user): Container
    {
        return $this->find($task, $user) ?? throw (new ModelNotFoundException)->setModel(Container::class);
    }

    /**
     * The task's main container when visible, otherwise the first secondary container the user can see.
     */
    public function find(Task $task, User $user): ?Container
    {
        $task->loadMissing('container');

        if ($task->container !== null && $this->containerViewer->allows($user, $task->container)) {
            return $task->container;
        }

        return $task->secondaryPlacements()
            ->whereHas('container', fn ($query) => $this->containerViewer->restrict($query, $user))
            ->with('container')
            ->orderBy('id')
            ->first()
            ?->container;
    }
}
