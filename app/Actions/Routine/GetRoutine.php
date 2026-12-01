<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineChangeData;
use App\Actions\Routine\Data\RoutineDetailsData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\ProposingRuns;
use App\Enums\RoutineAction;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\User;

class GetRoutine
{
    /**
     * How many of its latest changes come with it.
     */
    public const int RECENT_CHANGES = 20;

    public function __construct(
        private readonly BuildRoutineData $buildRoutineData,
        private readonly ProposingRuns $proposingRuns,
    ) {}

    /**
     * One routine with all its settings and its latest changes, each with the agent run that
     * proposed it, for the owner. Its history is `ListRoutineRuns`.
     */
    public function handle(User $viewer, AiRoutine $routine): RoutineDetailsData
    {
        $changes = AiRoutineChange::query()
            ->withoutGlobalScope('stack')
            ->with('user:id,name')
            ->where('routine_id', $routine->id)
            ->latest('id')
            ->limit(self::RECENT_CHANGES)
            ->get();

        $proposedBy = (int) $routine->owner_user_id === (int) $viewer->id
            ? $this->proposingRuns->handle($changes->pluck('run_id')->filter()->values())
            : collect();

        $changes = $changes->map(fn (AiRoutineChange $change): RoutineChangeData => new RoutineChangeData(
            change: $change->change,
            by_name: $change->user?->name,
            fields: isset($change->details['fields']) ? array_values((array) $change->details['fields']) : null,
            reason: isset($change->details['reason']) ? (string) $change->details['reason'] : null,
            at: $change->created_at->toIso8601String(),
            do_it: isset($change->details['do_it'])
                ? array_values(array_filter(array_map(
                    fn (mixed $action): ?RoutineAction => RoutineAction::tryFrom((string) $action),
                    (array) $change->details['do_it'],
                )))
                : null,
            proposed_by: $change->run_id === null ? null : $proposedBy->get($change->run_id),
        ));

        return new RoutineDetailsData(
            routine: $this->buildRoutineData->one($routine, $viewer),
            changes: $changes->all(),
        );
    }
}
