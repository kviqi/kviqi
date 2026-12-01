<?php

namespace App\Http\Controllers\Web;

use App\Actions\SprintSeries\CarryOverSprintTasks;
use App\Actions\SprintSeries\CreateNextSprintInSeries;
use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CarryOverSprintTasksData;
use App\Actions\SprintSeries\Data\CreateNextSprintInSeriesData;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\Data\UpdateSprintSeriesData;
use App\Actions\SprintSeries\DeleteSprintSeries;
use App\Actions\SprintSeries\GetSprintSeries;
use App\Actions\SprintSeries\ListSprintSeriesContainers;
use App\Actions\SprintSeries\UpdateSprintSeries;
use App\Http\Controllers\Controller;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SprintSeriesController extends Controller
{
    public function __construct(
        private readonly GetSprintSeries $getSprintSeries,
        private readonly ListSprintSeriesContainers $listSprintSeriesContainers,
        private readonly CreateSprintSeries $createSprintSeries,
        private readonly UpdateSprintSeries $updateSprintSeries,
        private readonly DeleteSprintSeries $deleteSprintSeries,
        private readonly CreateNextSprintInSeries $createNextSprintInSeries,
        private readonly CarryOverSprintTasks $carryOverSprintTasks,
    ) {}

    public function store(CreateSprintSeriesData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', SprintSeries::class);

        $this->createSprintSeries->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Render a series' settings: its name, sprint length and status set, its sprints and backlog, and deleting it. */
    public function settings(Request $request, SprintSeries $sprintSeries): Response
    {
        Gate::authorize('update', $sprintSeries);

        $viewer = $request->user();

        if (! $viewer instanceof User) {
            abort(403);
        }

        return Inertia::render('sprint-series/settings', [
            'sprint_series' => fn () => $this->getSprintSeries->handle($sprintSeries),
            'containers' => fn () => $this->listSprintSeriesContainers->handle($sprintSeries, $viewer),
        ]);
    }

    public function update(UpdateSprintSeriesData $data, SprintSeries $sprintSeries): RedirectResponse
    {
        Gate::authorize('update', $sprintSeries);

        $this->updateSprintSeries->handle($sprintSeries, $data);

        return redirect()->back();
    }

    /** Delete a series with its backlog and sprints. Its settings page is gone, so go to the dashboard. */
    public function destroy(SprintSeries $sprintSeries): RedirectResponse
    {
        Gate::authorize('delete', $sprintSeries);

        $this->deleteSprintSeries->handle($sprintSeries);

        return redirect()->route('dashboard');
    }

    public function storeNextSprint(
        CreateNextSprintInSeriesData $data,
        Request $request,
        SprintSeries $sprintSeries,
    ): RedirectResponse {
        Gate::authorize('createNextSprint', $sprintSeries);

        $this->createNextSprintInSeries->handle($request->user(), $sprintSeries, $data);

        return redirect()->back();
    }

    public function carryOverTasks(CarryOverSprintTasksData $data, Request $request): RedirectResponse
    {
        Gate::authorize('carryOver', SprintSeries::class);

        $this->carryOverSprintTasks->handle($request->user(), $data);

        return redirect()->back();
    }
}
