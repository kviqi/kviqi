<?php

namespace App\Http\Controllers\Api;

use App\Actions\Standup\Data\StandupDashboardData;
use App\Actions\Standup\GetStandupDashboard;
use App\Actions\Standup\RunStandup;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StandupController extends Controller
{
    public function __construct(
        private readonly GetStandupDashboard $getStandupDashboard,
        private readonly RunStandup $runStandup,
    ) {}

    /** Return standup notes and feature state for the authenticated user. */
    public function index(Request $request): StandupDashboardData
    {
        Gate::authorize('run-standup');

        return $this->getStandupDashboard->handle($request->user());
    }

    /** Queue a standup digest for the authenticated user. */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('run-standup');

        $note = $this->runStandup->handle($request->user());

        return new JsonResponse($note, Response::HTTP_ACCEPTED);
    }
}
