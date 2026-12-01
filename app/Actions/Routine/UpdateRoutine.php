<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\NextRoutineRunAt;
use App\Actions\Routine\Helpers\PrepareRoutineAttributes;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Actions\Routine\Helpers\RegrantRoutineRuns;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateRoutine
{
    public function __construct(
        private readonly PrepareRoutineAttributes $prepareRoutineAttributes,
        private readonly NextRoutineRunAt $nextRoutineRunAt,
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly BuildRoutineData $buildRoutineData,
        private readonly RegrantRoutineRuns $regrantRoutineRuns,
    ) {}

    /**
     * Change a routine's settings, checked as on creation. An active routine whose schedule
     * changed is due at the new schedule's next time. The change log keeps which fields changed
     * and any action newly set to Do it.
     *
     * @param  User  $owner  the routine's owner, as its policy checked them
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which this person approved
     *
     * @throws ValidationException with a plain message on what is wrong
     */
    public function handle(User $owner, AiRoutine $routine, UpdateRoutineData $data, ?AiRun $proposedBy = null): RoutineData
    {
        $attributes = $this->prepareRoutineAttributes->handle($owner, $data)->attributes;

        DB::transaction(function () use ($owner, $routine, $attributes, $proposedBy): void {
            $current = [
                ...$routine->only(array_keys($attributes)),
                'schedule' => $routine->scheduleData()->toStored(),
                'permissions' => $routine->permissionsData()->toStored(),
                'delivery' => $routine->deliveryData()->toStored(),
            ];
            $changed = array_values(array_filter(
                array_keys($attributes),
                fn (string $field): bool => $current[$field] != $attributes[$field],
            ));

            if ($changed === []) {
                return;
            }

            $newlyDoIt = array_values(array_diff(
                PrepareRoutineAttributes::doItActions($attributes['permissions']),
                PrepareRoutineAttributes::doItActions($routine->permissions ?? []),
            ));

            $routine->fill($attributes);

            if (in_array('schedule', $changed, true) && $routine->status === RoutineStatus::Active) {
                $routine->fill(['next_run_at' => $this->nextRoutineRunAt->after($routine->scheduleData(), now())]);
            }

            $routine->save();

            if (array_intersect($changed, ['permissions', 'container_id', 'allowed_recipients']) !== []) {
                $this->regrantRoutineRuns->handle($routine);
            }

            $this->recordRoutineChange->handle($routine, $owner, RoutineChangeKind::Updated, array_filter([
                'fields' => $changed,
                'do_it' => $newlyDoIt,
            ]), $proposedBy);
        });

        return $this->buildRoutineData->one($routine->refresh(), $owner);
    }
}
