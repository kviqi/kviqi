<?php

namespace App\Http\Controllers\Api;

use App\Actions\ContainerBrief\Data\ContainerBriefStateData;
use App\Actions\ContainerBrief\GetContainerBrief;
use App\Actions\ContainerBrief\RunContainerBrief;
use App\Enums\ContainerBriefStatus;
use App\Http\Controllers\Controller;
use App\Models\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ContainerBriefController extends Controller
{
    public function __construct(
        private readonly GetContainerBrief $getContainerBrief,
        private readonly RunContainerBrief $runContainerBrief,
    ) {}

    /** Return the latest status brief for a container. */
    public function show(Request $request, Container $container): ContainerBriefStateData
    {
        Gate::authorize('view', $container);

        return $this->getContainerBrief->handle($request->user(), $container);
    }

    /** Queue a status brief for every task in the container. */
    public function store(Request $request, Container $container): JsonResponse
    {
        Gate::authorize('view', $container);

        $brief = $this->runContainerBrief->handle($request->user(), $container);

        $status = $brief->status === ContainerBriefStatus::Queued
            ? Response::HTTP_ACCEPTED
            : Response::HTTP_OK;

        return new JsonResponse($brief, $status);
    }
}
