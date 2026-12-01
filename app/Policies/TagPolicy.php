<?php

namespace App\Policies;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function update(User $user, Tag $tag): bool
    {
        if ($tag->stack_id !== $user->stack_id) {
            return false;
        }

        if ($tag->container_id === null) {
            return $user->isStackAdmin();
        }

        $tag->loadMissing('container');

        return $tag->container !== null && app(ContainerViewer::class)->allows($user, $tag->container);
    }

    public function promote(User $user, Tag $tag): bool
    {
        return $tag->stack_id === $user->stack_id && $user->isStackAdmin();
    }
}
