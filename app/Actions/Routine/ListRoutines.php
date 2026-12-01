<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Models\AiRoutine;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListRoutines
{
    public function __construct(
        private readonly BuildRoutineData $buildRoutineData,
    ) {}

    /**
     * The viewer's own routines, or, for a stack admin who asks, all of their stack's, by name.
     *
     * @return Collection<int, RoutineData>
     */
    public function handle(User $viewer, bool $wholeStack = false): Collection
    {
        return $this->list($this->query($viewer, $wholeStack && $viewer->isStackAdmin()), $viewer);
    }

    /**
     * The routines that use this agent and the viewer may see: their own, or all of them for a stack admin.
     *
     * @return Collection<int, RoutineData>
     */
    public function forAgent(User $viewer, int $agentId): Collection
    {
        return $this->list($this->query($viewer, $viewer->isStackAdmin(), $agentId), $viewer);
    }

    /**
     * How many routines `forAgent()` lists, without building them.
     */
    public function countForAgent(User $viewer, int $agentId): int
    {
        return $this->query($viewer, $viewer->isStackAdmin(), $agentId)->count();
    }

    /**
     * The viewer's stack's routines: all of them, or only the viewer's own, and only this agent's when given.
     *
     * @return Builder<AiRoutine>
     */
    private function query(User $viewer, bool $wholeStack, ?int $agentId = null): Builder
    {
        return AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $viewer->stack_id)
            ->when($agentId !== null, fn (Builder $query) => $query->where('agent_id', $agentId))
            ->unless($wholeStack, fn (Builder $query) => $query->where('owner_user_id', $viewer->id));
    }

    /**
     * The routines, by name, as the viewer sees them.
     *
     * @param  Builder<AiRoutine>  $query
     * @return Collection<int, RoutineData>
     */
    private function list(Builder $query, User $viewer): Collection
    {
        $routines = $query
            ->with(BuildRoutineData::RELATIONS)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return $this->buildRoutineData->many($routines, $viewer);
    }
}
