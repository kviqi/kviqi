<?php

namespace App\Actions\Tag\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Models\Container;
use App\Models\Tag;
use App\Models\User;

class EnsureTagAccess
{
    public function container(User $user, Container $container): void
    {
        abort_unless(app(ContainerViewer::class)->allows($user, $container), 403);
    }

    public function update(User $user, Tag $tag): void
    {
        if ($user->is_admin) {
            return;
        }

        abort_unless($tag->stack_id === $user->stack_id, 403);

        if ($tag->container_id === null) {
            abort_unless($user->isStackAdmin(), 403);

            return;
        }

        $tag->loadMissing('container');
        $this->container($user, $tag->container);
    }

    public function promote(User $user, Tag $tag): void
    {
        abort_unless($user->is_admin || ($user->isStackAdmin() && $tag->stack_id === $user->stack_id), 403);
    }
}
