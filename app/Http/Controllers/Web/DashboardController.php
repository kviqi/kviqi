<?php

namespace App\Http\Controllers\Web;

use App\Actions\Dashboard\GetDashboardStats;
use App\Actions\Standup\GetStandupDashboard;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GetDashboardStats $getDashboardStats,
        private readonly GetStandupDashboard $getStandupDashboard,
    ) {}

    /** Render the dashboard page. */
    public function show(Request $request): Response
    {
        Gate::authorize('viewAny', Task::class);

        return Inertia::render('dashboard', [
            'stats' => fn () => $this->getDashboardStats->handle($request->user()),
            'standup' => fn () => $this->getStandupDashboard->handle($request->user()),
        ]);
    }
}
