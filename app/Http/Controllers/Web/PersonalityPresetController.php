<?php

namespace App\Http\Controllers\Web;

use App\Actions\PersonalityPreset\CreatePersonalityPreset;
use App\Actions\PersonalityPreset\Data\SavePersonalityPresetData;
use App\Actions\PersonalityPreset\DeletePersonalityPreset;
use App\Actions\PersonalityPreset\ListPersonalityPresets;
use App\Actions\PersonalityPreset\UpdatePersonalityPreset;
use App\Http\Controllers\Controller;
use App\Models\PersonalityPreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PersonalityPresetController extends Controller
{
    public function __construct(
        private readonly ListPersonalityPresets $listPresets,
        private readonly CreatePersonalityPreset $createPreset,
        private readonly UpdatePersonalityPreset $updatePreset,
        private readonly DeletePersonalityPreset $deletePreset,
    ) {}

    /** Render the workspace's presets for an admin to manage, beside kviqi's own. */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-personality-presets');

        return Inertia::render('stack-settings/agent-presets', [
            'personality_presets' => fn () => $this->listPresets->handle($request->user()),
        ]);
    }

    /** Add a preset to the workspace. */
    public function store(SavePersonalityPresetData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-personality-presets');

        $this->createPreset->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Change one of the workspace's presets. */
    public function update(SavePersonalityPresetData $data, PersonalityPreset $preset): RedirectResponse
    {
        Gate::authorize('manage-personality-presets');

        $this->updatePreset->handle($preset, $data);

        return redirect()->back();
    }

    /** Delete one of the workspace's presets. */
    public function destroy(PersonalityPreset $preset): RedirectResponse
    {
        Gate::authorize('manage-personality-presets');

        $this->deletePreset->handle($preset);

        return redirect()->back();
    }
}
