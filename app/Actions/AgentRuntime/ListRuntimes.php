<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\AgentRuntimeData;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Support\Collection;

class ListRuntimes
{
    /**
     * Stack admins see every runtime in the stack. Members see their own and the stack's
     * shared ones.
     *
     * @return Collection<int, AgentRuntimeData>
     */
    public function handle(User $user): Collection
    {
        return AiRuntime::query()
            ->with('owner')
            ->visibleTo($user)
            ->latest('id')
            ->get()
            ->map(fn (AiRuntime $runtime): AgentRuntimeData => AgentRuntimeData::fromModel($runtime, $user));
    }
}
