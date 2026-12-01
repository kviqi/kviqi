<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\DeleteRoutine;
use App\Actions\Routine\PauseRoutine;
use App\Actions\Routine\ResumeRoutine;
use App\Actions\Routine\UpdateRoutine;
use App\Enums\RoutineChangeProposal;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Carries out an agent's approved routine proposal as the approver, through the same actions
 * people use, which check everything again, and keeps the run that proposed it.
 */
class CarryOutRoutineProposal
{
    public function __construct(
        private readonly CreateRoutine $createRoutine,
        private readonly UpdateRoutine $updateRoutine,
        private readonly PauseRoutine $pauseRoutine,
        private readonly ResumeRoutine $resumeRoutine,
        private readonly DeleteRoutine $deleteRoutine,
        private readonly RoutineInput $routineInput,
    ) {}

    /**
     * Make the proposed routine for the actor, checked again as making it is now (routines on,
     * limits, access, mailer).
     *
     * @param  array<string, mixed>  $action  as `RoutineProposal::forNew()` stores it
     *
     * @throws ValidationException with the plain reason it can't be made
     */
    public function create(User $actor, AiRun $run, array $action): string
    {
        $routine = $this->createRoutine->handle($actor, CreateRoutineData::validateAndCreate((array) $action['routine']), $run);

        return "Made the routine \"{$routine->name}\"";
    }

    /**
     * Change one of the actor's routines, in their stack, that still uses the run's agent: an
     * update applies only the proposed fields (and May do actions) onto the routine as it is now.
     *
     * @param  array<string, mixed>  $action  as `RoutineProposal::forChange()` stores it
     *
     * @throws AuthorizationException when the routine is gone, or no longer the actor's or the agent's
     * @throws ValidationException when the change no longer fits
     */
    public function change(User $actor, AiRun $run, array $action): string
    {
        $routine = AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->with('agent')
            ->whereKey((int) ($action['routine']['id'] ?? 0))
            ->where('stack_id', $actor->stack_id)
            ->where('owner_user_id', $actor->id)
            ->where('agent_id', $run->agent_id)
            ->first()
            ?? throw new AuthorizationException('The routine is gone, or no longer uses this agent.');

        $change = RoutineChangeProposal::from((string) $action['change']);

        match ($change) {
            RoutineChangeProposal::Update => $this->updateRoutine->handle(
                $actor,
                $routine,
                UpdateRoutineData::validateAndCreate($this->routineInput->applied($this->routineInput->fromRoutine($routine), (array) $action['fields'])),
                $run,
            ),
            RoutineChangeProposal::Pause => $this->pauseRoutine->handle($actor, $routine, $run),
            RoutineChangeProposal::Resume => $this->resumeRoutine->handle($actor, $routine, $run),
            RoutineChangeProposal::Delete => $this->deleteRoutine->handle($actor, $routine, $run),
        };

        return Str::ucfirst($change->verb(done: true))." the routine \"{$routine->name}\"";
    }
}
