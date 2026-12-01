<?php

namespace App\Http\Controllers\Web;

use App\Actions\Standup\RunStandup;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class StandupController extends Controller
{
    public function __construct(
        private readonly RunStandup $runStandup,
    ) {}

    /** Queue a standup digest for the authenticated user. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('run-standup');

        $this->runStandup->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Standup queued.')]);

        return redirect()->back();
    }
}
