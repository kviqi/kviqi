<?php

namespace App\Http\Controllers\Api;

use App\Actions\Container\Data\ContainerData;
use App\Actions\SprintSeries\CarryOverSprintTasks;
use App\Actions\SprintSeries\CreateNextSprintInSeries;
use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CarryOverSprintTasksData;
use App\Actions\SprintSeries\Data\CreateNextSprintInSeriesData;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\Data\SprintSeriesData;
use App\Actions\SprintSeries\Data\UpdateSprintSeriesData;
use App\Actions\SprintSeries\DeleteSprintSeries;
use App\Actions\SprintSeries\GetSprintSeries;
use App\Actions\SprintSeries\ListSprintSeries;
use App\Actions\SprintSeries\UpdateSprintSeries;
use App\Http\Controllers\Controller;
use App\Models\SprintSeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class SprintSeriesController extends Controller
{
    public function __construct(
        private readonly ListSprintSeries $listSprintSeries,
        private readonly GetSprintSeries $getSprintSeries,
        private readonly CreateSprintSeries $createSprintSeries,
        private readonly UpdateSprintSeries $updateSprintSeries,
        private readonly DeleteSprintSeries $deleteSprintSeries,
        private readonly CreateNextSprintInSeries $createNextSprintInSeries,
        private readonly CarryOverSprintTasks $carryOverSprintTasks,
    ) {}

    /**
     * Return all sprint series.
     *
     * @return Collection<int, SprintSeriesData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', SprintSeries::class);

        return $this->listSprintSeries->handle($request->user());
    }

    /** Return a single sprint series. */
    public function show(SprintSeries $sprintSeries): SprintSeriesData
    {
        Gate::authorize('view', $sprintSeries);

        return $this->getSprintSeries->handle($sprintSeries);
    }

    /** Create a new sprint series. */
    public function store(CreateSprintSeriesData $data, Request $request): SprintSeriesData
    {
        Gate::authorize('create', SprintSeries::class);

        return $this->createSprintSeries->handle($request->user(), $data);
    }

    /** Update a sprint series. */
    public function update(UpdateSprintSeriesData $data, SprintSeries $sprintSeries): SprintSeriesData
    {
        Gate::authorize('update', $sprintSeries);

        return $this->updateSprintSeries->handle($sprintSeries, $data);
    }

    /** Delete a sprint series. */
    public function destroy(SprintSeries $sprintSeries): Response
    {
        Gate::authorize('delete', $sprintSeries);

        $this->deleteSprintSeries->handle($sprintSeries);

        return response()->noContent();
    }

    /** Create the next sprint in a series. */
    public function storeNextSprint(
        CreateNextSprintInSeriesData $data,
        Request $request,
        SprintSeries $sprintSeries,
    ): ContainerData {
        Gate::authorize('createNextSprint', $sprintSeries);

        return $this->createNextSprintInSeries->handle($request->user(), $sprintSeries, $data);
    }

    /** Carry incomplete tasks from one sprint to another. */
    public function carryOverTasks(CarryOverSprintTasksData $data, Request $request): JsonResponse
    {
        Gate::authorize('carryOver', SprintSeries::class);

        $result = $this->carryOverSprintTasks->handle($request->user(), $data);

        return new JsonResponse($result, Response::HTTP_ACCEPTED);
    }
}
