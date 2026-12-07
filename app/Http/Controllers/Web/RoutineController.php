<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\Container\ListContainers;
use App\Actions\Conversation\ListConversations;
use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\SetRoutinesEnabledData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\DeleteRoutine;
use App\Actions\Routine\GetRoutine;
use App\Actions\Routine\GetRoutineSettings;
use App\Actions\Routine\ListRoutineRuns;
use App\Actions\Routine\ListRoutines;
use App\Actions\Routine\ListRoutineTemplates;
use App\Actions\Routine\PauseRoutine;
use App\Actions\Routine\ResumeRoutine;
use App\Actions\Routine\RunRoutineNow;
use App\Actions\Routine\SetRoutinesEnabled;
use App\Actions\Routine\UpdateRoutine;
use App\Enums\RoutineStatus;
use App\Http\Controllers\Controller;
use App\Models\AiRoutine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\Response;

class RoutineController extends Controller
{
    public function __construct(
        private readonly ListRoutines $listRoutines,
        private readonly GetRoutine $getRoutine,
        private readonly ListRoutineRuns $listRoutineRuns,
        private readonly GetRoutineSettings $getRoutineSettings,
        private readonly CreateRoutine $createRoutine,
        private readonly UpdateRoutine $updateRoutine,
        private readonly PauseRoutine $pauseRoutine,
        private readonly ResumeRoutine $resumeRoutine,
        private readonly DeleteRoutine $deleteRoutine,
        private readonly RunRoutineNow $runRoutineNow,
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ListContainers $listContainers,
        private readonly ListConversations $listConversations,
        private readonly SetRoutinesEnabled $setRoutinesEnabled,
        private readonly ListRoutineTemplates $listRoutineTemplates,
    ) {}

    /** Render the routines page: your routines (all of the stack's for an admin who asks with `?all=1`), the templates to start from, and what the new-routine sheet needs. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AiRoutine::class);

        return Inertia::render('routines/index', [
            'routines' => fn () => $this->listRoutines->handle($request->user(), $request->boolean('all')),
            'settings' => fn () => $this->getRoutineSettings->handle($request->user()),
            'templates' => Inertia::once(fn () => $this->listRoutineTemplates->handle()),
            ...$this->formProps($request),
        ]);
    }

    /** Render one routine's page: its settings, history and changes. */
    public function show(AiRoutine $routine, Request $request): Response
    {
        Gate::authorize('view', $routine);

        return Inertia::render('routines/show', [
            'routine' => fn () => $this->getRoutine->handle($request->user(), $routine),
            'history' => fn () => $this->listRoutineRuns->handle($request->user(), $routine, $request->integer('page', 1)),
            'settings' => fn () => $this->getRoutineSettings->handle($request->user()),
            ...$this->formProps($request),
        ]);
    }

    /** Make a routine, then open it. */
    public function store(CreateRoutineData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', AiRoutine::class);

        $routine = $this->createRoutine->handle($request->user(), $data);

        return to_route('routines.show', $routine->public_id);
    }

    public function update(UpdateRoutineData $data, AiRoutine $routine, Request $request): RedirectResponse
    {
        Gate::authorize('update', $routine);

        $this->updateRoutine->handle($request->user(), $routine, $data);

        return redirect()->back();
    }

    public function pause(AiRoutine $routine, Request $request): RedirectResponse
    {
        Gate::authorize('pause', $routine);

        $this->pauseRoutine->handle($request->user(), $routine);

        return redirect()->back();
    }

    public function resume(AiRoutine $routine, Request $request): RedirectResponse
    {
        Gate::authorize('resume', $routine);

        $this->resumeRoutine->handle($request->user(), $routine);

        return redirect()->back();
    }

    public function run(AiRoutine $routine, Request $request): RedirectResponse
    {
        Gate::authorize('run', $routine);

        $this->runRoutineNow->handle($request->user(), $routine);

        return redirect()->back();
    }

    /** Delete a routine, then show the routines list (its own page is gone). */
    public function destroy(AiRoutine $routine, Request $request): RedirectResponse
    {
        Gate::authorize('delete', $routine);

        $this->deleteRoutine->handle($request->user(), $routine);

        return to_route('routines.index');
    }

    /** Ask before pausing a routine from the signed link in its email to its owner. */
    public function confirmEmailPause(AiRoutine $routine, Request $request): View
    {
        return view('routines.email-pause', [
            'routineName' => $routine->name,
            'isPaused' => $routine->status === RoutineStatus::Paused,
            'pauseUrl' => $request->fullUrl(),
        ]);
    }

    /** Pause a routine from the signed link in its email to its owner, as the owner. */
    public function emailPause(AiRoutine $routine): View
    {
        $this->pauseRoutine->handle($routine->owner ?? abort(404), $routine);

        return view('routines.email-pause', ['routineName' => $routine->name, 'isPaused' => true, 'pauseUrl' => null]);
    }

    /** Render the stack's routine setting, for stack settings. */
    public function settings(Request $request): Response
    {
        Gate::authorize('viewAny', AiRoutine::class);

        return Inertia::render('stack-settings/routines', [
            'settings' => fn () => $this->getRoutineSettings->handle($request->user()),
        ]);
    }

    /** Turn routines on or off for the stack. Stack admins only. */
    public function updateSettings(SetRoutinesEnabledData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-routines');

        $this->setRoutinesEnabled->handle($request->user(), $data);

        return redirect()->back();
    }

    /**
     * What the routine form picks from: the agents you may run, the containers you can see
     * for its scope, and your conversations for where its answer goes, chats that belong to a
     * container included. Loaded only by the partial reload the sheet makes when it opens.
     *
     * @return array<string, OptionalProp>
     */
    private function formProps(Request $request): array
    {
        return [
            'agents' => Inertia::optional(fn () => $this->listUsableAgents->handle($request->user())),
            'containers' => Inertia::optional(fn () => $this->listContainers->handle($request->user())),
            'conversations' => Inertia::optional(fn () => $this->listConversations->handle($request->user(), withContainerChats: true)),
        ];
    }
}
