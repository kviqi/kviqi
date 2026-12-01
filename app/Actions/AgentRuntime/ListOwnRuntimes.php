<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\AgentRuntimeData;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Support\Collection;

class ListOwnRuntimes
{
    /**
     * The machines this person can put agents on: their own and, for a stack admin, the
     * stack's shared ones.
     *
     * @return Collection<int, AgentRuntimeData>
     */
    public function handle(User $user): Collection
    {
        return AiRuntime::query()
            ->with('owner')
            ->usableBy($user)
            ->latest('id')
            ->get()
            ->map(fn (AiRuntime $runtime): AgentRuntimeData => AgentRuntimeData::fromModel($runtime, $user));
    }
}
