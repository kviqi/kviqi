<?php

namespace App\Actions\Container\Helpers;

use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ApplyVisibleContainersScope
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * Apply ListContainers visibility: stack scope, then stack-wide or invited containers.
     *
     * Platform admins are unrestricted. Stack admins see all containers in their stack.
     * Members see stack-visible containers and containers they are invited to.
     *
     * @param  Builder<Container>  $query
     * @return Builder<Container>
     */
    public function handle(Builder $query, User $user): Builder
    {
        return $query
            ->when(! $user->is_admin, fn (Builder $builder) => $builder->where('stack_id', $user->stack_id))
            ->when(
                ! $user->is_admin && ! $user->isStackAdmin(),
                fn (Builder $builder) => $this->containerViewer->restrict($builder, $user),
            );
    }
}
