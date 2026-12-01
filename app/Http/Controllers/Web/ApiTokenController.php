<?php

namespace App\Http\Controllers\Web;

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\ApiToken\DeleteApiToken;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    public function __construct(
        private readonly CreateApiToken $createApiToken,
        private readonly DeleteApiToken $deleteApiToken,
    ) {}

    /** Create a new personal API token via session auth. The page gets its value once, as `api_token`. */
    public function store(CreateApiTokenData $data, Request $request): RedirectResponse
    {
        $result = $this->createApiToken->handle($request->user(), $data);

        Inertia::flash('api_token', $result->token);

        return redirect()->back();
    }

    /** Delete a personal API token owned by the authenticated user. */
    public function destroy(PersonalAccessToken $personalAccessToken, Request $request): RedirectResponse
    {
        $this->deleteApiToken->handle($request->user(), $personalAccessToken);

        return redirect()->back();
    }
}
