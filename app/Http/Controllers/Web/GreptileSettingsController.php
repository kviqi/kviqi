<?php

namespace App\Http\Controllers\Web;

use App\Actions\Greptile\ClearGreptileApiKey;
use App\Actions\Greptile\Data\UpdateGreptileApiKeyData;
use App\Actions\Greptile\SetGreptileApiKey;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class GreptileSettingsController extends Controller
{
    public function __construct(
        private readonly SetGreptileApiKey $setGreptileApiKey,
        private readonly ClearGreptileApiKey $clearGreptileApiKey,
    ) {}

    /** Check and save the stack's Greptile API key. */
    public function update(UpdateGreptileApiKeyData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        $this->setGreptileApiKey->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Greptile key saved.')]);

        return redirect()->back();
    }

    /** Remove the stack's Greptile API key. */
    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-github');

        $this->clearGreptileApiKey->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Greptile key removed.')]);

        return redirect()->back();
    }
}
