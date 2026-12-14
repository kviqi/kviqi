<?php

namespace App\Actions\Container\Helpers;

use App\Enums\ContainerVisibility;
use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ContainerViewer
{
    /**
     * Platform admins see every container. Stack admins see every container in
     * their stack. Other members see stack-visible containers and containers
     * they are invited to. Guests see only containers they are invited to.
     */
    public function allows(User $user, Container $container): bool
    {
        if ($user->is_admin) {
            return true;
        }

        if ((int) $container->stack_id !== (int) $user->stack_id) {
            return false;
        }

        if ($user->isStackAdmin()) {
            return true;
        }

        if ($container->visibility === ContainerVisibility::Stack && $user->seesWholeStack()) {
            return true;
        }

        if ($container->relationLoaded('users')) {
            return $container->users->contains(fn (User $member): bool => (int) $member->id === (int) $user->id);
        }

        return $container->users()->where('users.id', $user->id)->exists();
    }

    /**
     * Limit a container query to what a non-admin stack member may see.
     *
     * @param  Builder<Container>  $query
     * @return Builder<Container>
     */
    public function restrict(Builder $query, User $user): Builder
    {
        if (! $user->seesWholeStack()) {
            return $query->whereHas(
                'users',
                fn (Builder $memberQuery) => $memberQuery->where('users.id', $user->id),
            );
        }

        return $query->where(function (Builder $visible) use ($user): void {
            $visible
                ->where('visibility', ContainerVisibility::Stack->value)
                ->orWhereHas(
                    'users',
                    fn (Builder $memberQuery) => $memberQuery->where('users.id', $user->id),
                );
        });
    }
}
