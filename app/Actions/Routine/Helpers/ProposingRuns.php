<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\Data\RoutineCreatorData;
use App\Models\AiRun;
use Illuminate\Support\Collection;

/**
 * The agent runs that proposed routines or changes to them, as their owners see them: the
 * agent's name, and the conversation or task each was proposed in, in two queries at most.
 */
class ProposingRuns
{
    /**
     * @param  Collection<int, int>  $runIds
     * @return Collection<int, RoutineCreatorData>
     */
    public function handle(Collection $runIds): Collection
    {
        if ($runIds->isEmpty()) {
            return collect();
        }

        return AiRun::query()
            ->withoutGlobalScope('stack')
            ->with([
                'conversation' => fn ($conversation) => $conversation->withoutGlobalScope('stack')->select(['id', 'public_id']),
                'task:id,public_id',
            ])
            ->whereKey($runIds->unique()->values())
            ->select(['id', 'conversation_id', 'task_id', 'agent_snapshot->name as agent_name'])
            ->get()
            ->mapWithKeys(fn (AiRun $run): array => [(int) $run->id => new RoutineCreatorData(
                agent_name: (string) $run->getAttribute('agent_name'),
                conversation_public_id: $run->conversation?->public_id,
                task_public_id: $run->task?->public_id,
            )]);
    }
}
