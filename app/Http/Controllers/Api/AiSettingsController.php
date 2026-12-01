<?php

namespace App\Http\Controllers\Api;

use App\Actions\AiSettings\Data\AiSettingsData;
use App\Actions\AiSettings\Data\AiSettingsPageData;
use App\Actions\AiSettings\Data\UpdateAiSettingsData;
use App\Actions\AiSettings\GetAiSettings;
use App\Actions\AiSettings\UpdateAiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiSettingsController extends Controller
{
    public function __construct(
        private readonly GetAiSettings $getAiSettings,
        private readonly UpdateAiSettings $updateAiSettings,
    ) {}

    /** Return stack AI settings and provider catalog. */
    public function show(Request $request): AiSettingsPageData
    {
        Gate::authorize('manage-stack-ai');

        return $this->getAiSettings->handle($request->user());
    }

    /** Update stack AI settings. */
    public function update(UpdateAiSettingsData $data, Request $request): AiSettingsData
    {
        Gate::authorize('manage-stack-ai');

        return $this->updateAiSettings->handle($request->user(), $data);
    }
}
