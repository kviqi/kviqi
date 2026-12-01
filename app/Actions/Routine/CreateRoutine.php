<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Actions\Routine\Helpers\GenerateRoutinePublicId;
use App\Actions\Routine\Helpers\NextRoutineRunAt;
use App\Actions\Routine\Helpers\PreparedRoutine;
use App\Actions\Routine\Helpers\PrepareRoutineAttributes;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateRoutine
{
    public function __construct(
        private readonly PrepareRoutineAttributes $prepareRoutineAttributes,
        private readonly EnsureRoutineLimits $ensureRoutineLimits,
        private readonly GenerateRoutinePublicId $generateRoutinePublicId,
        private readonly NextRoutineRunAt $nextRoutineRunAt,
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly BuildRoutineData $buildRoutineData,
    ) {}

    /**
     * Make an active routine for its owner, due at the schedule's next time. Routines must be
     * on for the stack, and the owner and the stack must be under their limits.
     *
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which this person approved
     *
     * @throws ValidationException with a plain message on what is wrong
     */
    public function handle(User $owner, CreateRoutineData $data, ?AiRun $proposedBy = null): RoutineData
    {
        $attributes = $this->check($owner, $data)->attributes;

        $routine = DB::transaction(function () use ($owner, $data, $attributes, $proposedBy): AiRoutine {
            $this->ensureRoutineLimits->handle($owner);

            $routine = AiRoutine::create([
                ...$attributes,
                'public_id' => $this->generateRoutinePublicId->handle(),
                'stack_id' => $owner->stack_id,
                'owner_user_id' => $owner->id,
                'status' => RoutineStatus::Active,
                'next_run_at' => $this->nextRoutineRunAt->after($data->schedule, now()),
                'failure_count' => 0,
                'created_by_run_id' => $proposedBy?->id,
            ]);

            $this->recordRoutineChange->handle($routine, $owner, RoutineChangeKind::Created, array_filter([
                'do_it' => PrepareRoutineAttributes::doItActions($attributes['permissions']),
            ]), $proposedBy);

            return $routine;
        });

        return $this->buildRoutineData->one($routine, $owner);
    }

    /**
     * Check a new routine as its owner, as making it does, and return it as it would be stored:
     * routines on for the stack, every setting allowed (`PrepareRoutineAttributes`), and room
     * under the limits, which making it checks again under a lock.
     *
     * @throws ValidationException with a plain message on what is wrong
     */
    public function check(User $owner, CreateRoutineData $data): PreparedRoutine
    {
        $this->ensureRoutineLimits->ensureEnabled($owner);
        $prepared = $this->prepareRoutineAttributes->handle($owner, $data);
        $this->ensureRoutineLimits->handle($owner);

        return $prepared;
    }
}
