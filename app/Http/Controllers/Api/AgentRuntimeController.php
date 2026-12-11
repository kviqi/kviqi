<?php

namespace App\Http\Controllers\Api;

use App\Actions\AgentRuntime\Data\AgentRuntimeData;
use App\Actions\AgentRuntime\Data\PairingStartedData;
use App\Actions\AgentRuntime\Data\PairingStatusData;
use App\Actions\AgentRuntime\Data\PollPairingData;
use App\Actions\AgentRuntime\Data\RenameRuntimeData;
use App\Actions\AgentRuntime\Data\RunGitHubData;
use App\Actions\AgentRuntime\Data\RuntimeSyncData;
use App\Actions\AgentRuntime\Data\RuntimeSyncResultData;
use App\Actions\AgentRuntime\Data\StartPairingData;
use App\Actions\AgentRuntime\ListRuntimes;
use App\Actions\AgentRuntime\PollPairing;
use App\Actions\AgentRuntime\RefreshRunGitHubLogin;
use App\Actions\AgentRuntime\RenameRuntime;
use App\Actions\AgentRuntime\RevokeRuntime;
use App\Actions\AgentRuntime\StartPairing;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Http\Controllers\Controller;
use App\Models\AiRuntime;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class AgentRuntimeController extends Controller
{
    public function __construct(
        private readonly StartPairing $startPairing,
        private readonly PollPairing $pollPairing,
        private readonly SyncRuntime $syncRuntime,
        private readonly ListRuntimes $listRuntimes,
        private readonly RevokeRuntime $revokeRuntime,
        private readonly RenameRuntime $renameRuntime,
        private readonly RefreshRunGitHubLogin $refreshRunGitHubLogin,
    ) {}

    /** Start pairing a daemon. */
    public function startPairing(StartPairingData $data): PairingStartedData
    {
        return $this->startPairing->handle($data);
    }

    /** Check whether a pairing has been approved. */
    public function pollPairing(PollPairingData $data): PairingStatusData
    {
        return $this->pollPairing->handle($data);
    }

    /** Exchange reports and work with a daemon. */
    public function sync(RuntimeSyncData $data, Request $request): RuntimeSyncResultData
    {
        return $this->syncRuntime->handle($request->attributes->get('runtime'), $data);
    }

    /** A fresh GitHub App login for a run the daemon is working on. */
    public function gitHubLogin(string $attempt, Request $request): RunGitHubData
    {
        return $this->refreshRunGitHubLogin->handle($request->attributes->get('runtime'), $attempt);
    }

    /**
     * List the runtimes this user can see.
     *
     * @return Collection<int, AgentRuntimeData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('pair-runtimes');

        return $this->listRuntimes->handle($request->user());
    }

    /** Rename a runtime. */
    public function update(AiRuntime $runtime, RenameRuntimeData $data, Request $request): AgentRuntimeData
    {
        Gate::authorize('update', $runtime);

        return AgentRuntimeData::fromModel($this->renameRuntime->handle($runtime, $data)->loadMissing('owner'), $request->user());
    }

    /** Revoke a runtime. */
    public function destroy(AiRuntime $runtime): Response
    {
        Gate::authorize('delete', $runtime);

        $this->revokeRuntime->handle($runtime);

        return response()->noContent();
    }
}
