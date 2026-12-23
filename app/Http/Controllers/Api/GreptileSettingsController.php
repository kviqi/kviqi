<?php

namespace App\Http\Controllers\Api;

use App\Actions\Greptile\ClearGreptileApiKey;
use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Actions\Greptile\Data\SetGreptileMinimumScoreData;
use App\Actions\Greptile\Data\UpdateGreptileApiKeyData;
use App\Actions\Greptile\GetGreptileSettings;
use App\Actions\Greptile\SetGreptileApiKey;
use App\Actions\Greptile\SetGreptileMinimumScore;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GreptileSettingsController extends Controller
{
    public function __construct(
        private readonly GetGreptileSettings $getGreptileSettings,
        private readonly SetGreptileApiKey $setGreptileApiKey,
        private readonly ClearGreptileApiKey $clearGreptileApiKey,
        private readonly SetGreptileMinimumScore $setGreptileMinimumScore,
    ) {}

    /** Return whether the stack has a Greptile API key. The key itself is never returned. */
    public function show(Request $request): GreptileSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->getGreptileSettings->handle($request->user());
    }

    /** Check and save the stack's Greptile API key. */
    public function update(UpdateGreptileApiKeyData $data, Request $request): GreptileSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->setGreptileApiKey->handle($request->user(), $data);
    }

    /** Set the lowest Greptile score that approves a pull request in the stack. */
    public function minimumScore(SetGreptileMinimumScoreData $data, Request $request): GreptileSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->setGreptileMinimumScore->handle($request->user(), $data);
    }

    /** Remove the stack's Greptile API key. */
    public function destroy(Request $request): GreptileSettingsData
    {
        Gate::authorize('manage-stack-github');

        return $this->clearGreptileApiKey->handle($request->user());
    }
}
