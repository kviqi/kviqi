<?php

namespace App\Actions\Task\Helpers;

use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Auth;

/**
 * Who the task activity log names for a change. Normally the signed-in person. Work done with
 * nobody signed in, such as an agent moving its task while its runtime syncs, names its actor
 * here, along with the person it acts for.
 */
#[Scoped]
class TaskActivityActor
{
    private ?User $actor = null;

    private ?User $onBehalfOf = null;

    /**
     * Run the callback with the log naming `$actor`, acting for `$onBehalfOf`. With no actor it
     * names the signed-in person.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function actingAs(?User $actor, ?User $onBehalfOf, callable $callback): mixed
    {
        $this->actor = $actor;
        $this->onBehalfOf = $onBehalfOf;

        try {
            return $callback();
        } finally {
            $this->actor = $this->onBehalfOf = null;
        }
    }

    public function actor(): ?User
    {
        return $this->actor ?? Auth::user();
    }

    public function onBehalfOf(): ?User
    {
        return $this->onBehalfOf;
    }
}
