<?php

namespace App\Http\Controllers\Api;

use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Data\RoutineDetailsData;
use App\Actions\Routine\Data\RoutineRunData;
use App\Actions\Routine\Data\RoutineRunPageData;
use App\Actions\Routine\Data\RoutineSettingsData;
use App\Actions\Routine\Data\SetRoutinesEnabledData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\DeleteRoutine;
use App\Actions\Routine\GetRoutine;
use App\Actions\Routine\GetRoutineSettings;
use App\Actions\Routine\ListRoutineRuns;
use App\Actions\Routine\ListRoutines;
use App\Actions\Routine\PauseRoutine;
use App\Actions\Routine\ResumeRoutine;
use App\Actions\Routine\RunRoutineNow;
use App\Actions\Routine\SetRoutinesEnabled;
use App\Actions\Routine\UpdateRoutine;
use App\Http\Controllers\Controller;
use App\Models\AiRoutine;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class RoutineController extends Controller
{
    public function __construct(
        private readonly ListRoutines $listRoutines,
        private readonly GetRoutine $getRoutine,
        private readonly ListRoutineRuns $listRoutineRuns,
        private readonly CreateRoutine $createRoutine,
        private readonly UpdateRoutine $updateRoutine,
        private readonly PauseRoutine $pauseRoutine,
        private readonly ResumeRoutine $resumeRoutine,
        private readonly DeleteRoutine $deleteRoutine,
        private readonly RunRoutineNow $runRoutineNow,
        private readonly GetRoutineSettings $getRoutineSettings,
        private readonly SetRoutinesEnabled $setRoutinesEnabled,
    ) {}

    /**
     * Return your routines, or all of the stack's for a stack admin who asks with `?all=1`.
     *
     * @return Collection<int, RoutineData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', AiRoutine::class);

        return $this->listRoutines->handle($request->user(), $request->boolean('all'));
    }

    /** Return one routine with its latest history and changes. */
    public function show(AiRoutine $routine, Request $request): RoutineDetailsData
    {
        Gate::authorize('view', $routine);

        return $this->getRoutine->handle($request->user(), $routine);
    }

    /** Return a page of the routine's history, newest first. */
    public function runs(AiRoutine $routine, Request $request): RoutineRunPageData
    {
        Gate::authorize('view', $routine);

        return $this->listRoutineRuns->handle($request->user(), $routine, $request->integer('page', 1));
    }

    public function store(CreateRoutineData $data, Request $request): RoutineData
    {
        Gate::authorize('create', AiRoutine::class);

        return $this->createRoutine->handle($request->user(), $data);
    }

    public function update(UpdateRoutineData $data, AiRoutine $routine, Request $request): RoutineData
    {
        Gate::authorize('update', $routine);

        return $this->updateRoutine->handle($request->user(), $routine, $data);
    }

    public function pause(AiRoutine $routine, Request $request): RoutineData
    {
        Gate::authorize('pause', $routine);

        return $this->pauseRoutine->handle($request->user(), $routine);
    }

    public function resume(AiRoutine $routine, Request $request): RoutineData
    {
        Gate::authorize('resume', $routine);

        return $this->resumeRoutine->handle($request->user(), $routine);
    }

    /** Queue a run of the routine now, outside its schedule. */
    public function run(AiRoutine $routine, Request $request): RoutineRunData
    {
        Gate::authorize('run', $routine);

        return $this->runRoutineNow->handle($request->user(), $routine);
    }

    public function destroy(AiRoutine $routine, Request $request): Response
    {
        Gate::authorize('delete', $routine);

        $this->deleteRoutine->handle($request->user(), $routine);

        return response()->noContent();
    }

    /** Whether routines are on for your stack, and the limits. */
    public function settings(Request $request): RoutineSettingsData
    {
        Gate::authorize('viewAny', AiRoutine::class);

        return $this->getRoutineSettings->handle($request->user());
    }

    /** Turn routines on or off for your stack. Stack admins only. */
    public function updateSettings(SetRoutinesEnabledData $data, Request $request): RoutineSettingsData
    {
        Gate::authorize('manage-stack-routines');

        return $this->setRoutinesEnabled->handle($request->user(), $data);
    }
}
