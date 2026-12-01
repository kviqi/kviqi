<?php

namespace App\Http\Controllers\Api;

use App\Actions\Dashboard\Data\DashboardStatsData;
use App\Actions\Dashboard\GetDashboardStats;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GetDashboardStats $getDashboardStats,
    ) {}

    /** Return dashboard stats for the authenticated user. */
    public function show(Request $request): DashboardStatsData
    {
        Gate::authorize('viewAny', Task::class);

        return $this->getDashboardStats->handle($request->user());
    }
}
