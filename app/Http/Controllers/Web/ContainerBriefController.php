<?php

namespace App\Http\Controllers\Web;

use App\Actions\ContainerBrief\RunContainerBrief;
use App\Http\Controllers\Controller;
use App\Models\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ContainerBriefController extends Controller
{
    public function __construct(
        private readonly RunContainerBrief $runContainerBrief,
    ) {}

    /** Queue a status brief for every task in the container. */
    public function store(Request $request, Container $container): RedirectResponse
    {
        Gate::authorize('view', $container);

        $this->runContainerBrief->handle($request->user(), $container);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status brief queued.')]);

        return redirect()->back();
    }
}
