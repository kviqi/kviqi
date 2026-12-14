<?php

namespace App\Policies;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Models\Container;
use App\Models\User;

class ContainerPolicy
{
    /**
     * Any authenticated user can see the listing (results are scoped in the action layer).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Stack admins may view any container in their stack.
     * Members may view stack-visible containers and containers they are invited to.
     * Platform admins bypass via Gate::before; cross-stack binding returns 404.
     */
    public function view(User $user, Container $container): bool
    {
        return app(ContainerViewer::class)->allows($user, $container);
    }

    /**
     * Any stack member may create containers in their stack. Guests may not.
     */
    public function create(User $user): bool
    {
        return $user->hasStack() && $user->canManageContainers();
    }

    /**
     * Any stack member may update containers in their stack. Guests may not.
     */
    public function update(User $user, Container $container): bool
    {
        return $user->canManageContainers() && $container->stack_id === $user->stack_id;
    }

    /**
     * Any stack member may delete containers in their stack. Guests may not.
     */
    public function delete(User $user, Container $container): bool
    {
        return $user->canManageContainers() && $container->stack_id === $user->stack_id;
    }

    /**
     * Any stack member may sync container membership in their stack. Guests may not.
     */
    public function syncUsers(User $user, Container $container): bool
    {
        return $user->canManageContainers() && $container->stack_id === $user->stack_id;
    }

    /**
     * Only stack admins set how agents work a container's board, since a lane starts agents on
     * everyone's tasks there.
     */
    public function manageAgentLanes(User $user, Container $container): bool
    {
        return $this->update($user, $container) && $user->isStackAdmin();
    }
}
