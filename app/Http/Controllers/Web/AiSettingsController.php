<?php

namespace App\Http\Controllers\Web;

use App\Actions\AiSettings\Data\UpdateAiSettingsData;
use App\Actions\AiSettings\GetAiSettings;
use App\Actions\AiSettings\UpdateAiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function __construct(
        private readonly GetAiSettings $getAiSettings,
        private readonly UpdateAiSettings $updateAiSettings,
    ) {}

    /** Render stack AI settings. */
    public function edit(Request $request): Response
    {
        Gate::authorize('manage-stack-ai');

        return Inertia::render('stack-settings/ai', $this->getAiSettings->handle($request->user()));
    }

    /** Update stack AI settings. */
    public function update(UpdateAiSettingsData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-ai');

        $this->updateAiSettings->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI settings saved.')]);

        return redirect()->back();
    }
}
