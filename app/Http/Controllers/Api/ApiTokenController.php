<?php

namespace App\Http\Controllers\Api;

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\ApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenResultData;
use App\Actions\ApiToken\Data\IssueApiTokenData;
use App\Actions\ApiToken\DeleteApiToken;
use App\Actions\ApiToken\DeleteCurrentApiToken;
use App\Actions\ApiToken\IssueApiToken;
use App\Actions\ApiToken\ListApiTokens;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    public function __construct(
        private readonly ListApiTokens $listApiTokens,
        private readonly CreateApiToken $createApiToken,
        private readonly DeleteApiToken $deleteApiToken,
        private readonly IssueApiToken $issueApiToken,
        private readonly DeleteCurrentApiToken $deleteCurrentApiToken,
    ) {}

    /**
     * Issue a token via email + password credentials (unauthenticated endpoint).
     *
     * Transport-only justification: the web transport uses session-based auth
     * (Fortify), so this credential exchange is API-only by design.
     */
    public function issue(IssueApiTokenData $data): CreateApiTokenResultData
    {
        return $this->issueApiToken->handle($data);
    }

    /**
     * Return all personal API tokens for the authenticated user.
     *
     * @return Collection<int, ApiTokenData>
     */
    public function index(Request $request): Collection
    {
        return $this->listApiTokens->handle($request->user());
    }

    /** Create a new personal API token and return the plain-text value once. */
    public function store(CreateApiTokenData $data, Request $request): CreateApiTokenResultData
    {
        return $this->createApiToken->handle($request->user(), $data);
    }

    /** Delete a personal API token owned by the authenticated user. */
    public function destroy(PersonalAccessToken $personalAccessToken, Request $request): Response
    {
        $this->deleteApiToken->handle($request->user(), $personalAccessToken);

        return response()->noContent();
    }

    /** Delete the token this request was made with, so a client can sign itself out. */
    public function destroyCurrent(Request $request): Response
    {
        $this->deleteCurrentApiToken->handle($request->user()->currentAccessToken());

        return response()->noContent();
    }
}
