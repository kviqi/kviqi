<?php

namespace App\Http\Controllers\Web;

use App\Actions\AgentRuntime\ApprovePairing;
use App\Actions\AgentRuntime\BuildRuntimeInstallScript;
use App\Actions\AgentRuntime\BuildWindowsInstallScript;
use App\Actions\AgentRuntime\CreateInstallToken;
use App\Actions\AgentRuntime\Data\ApprovePairingData;
use App\Actions\AgentRuntime\Data\CreateInstallTokenData;
use App\Actions\AgentRuntime\Data\RenameRuntimeData;
use App\Actions\AgentRuntime\ListRuntimeDownloads;
use App\Actions\AgentRuntime\ListRuntimes;
use App\Actions\AgentRuntime\RenameRuntime;
use App\Actions\AgentRuntime\RevokeRuntime;
use App\Actions\ApiRuntime\AddApiRuntime;
use App\Actions\ApiRuntime\Data\AddApiRuntimeData;
use App\Actions\CursorCloud\AddCursorCloud;
use App\Actions\CursorCloud\Data\AddCursorCloudData;
use App\Http\Controllers\Controller;
use App\Models\AiRuntime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AgentRuntimeController extends Controller
{
    public function __construct(
        private readonly AddCursorCloud $addCursorCloud,
        private readonly AddApiRuntime $addApiRuntime,
        private readonly ListRuntimes $listRuntimes,
        private readonly ApprovePairing $approvePairing,
        private readonly RevokeRuntime $revokeRuntime,
        private readonly RenameRuntime $renameRuntime,
        private readonly ListRuntimeDownloads $listRuntimeDownloads,
        private readonly CreateInstallToken $createInstallToken,
        private readonly BuildRuntimeInstallScript $buildRuntimeInstallScript,
        private readonly BuildWindowsInstallScript $buildWindowsInstallScript,
    ) {}

    /** Render the runtimes settings page. */
    public function index(Request $request): Response
    {
        Gate::authorize('pair-runtimes');

        return Inertia::render('stack-settings/runtimes', [
            'runtimes' => $this->listRuntimes->handle($request->user()),
            'code' => (string) $request->query('code', ''),
            'downloads' => fn () => $this->listRuntimeDownloads->handle(),
            'server_url' => $request->getSchemeAndHttpHost(),
            'can_share' => Gate::allows('share-runtimes'),
        ]);
    }

    /** Approve a daemon's pairing code. */
    public function approve(ApprovePairingData $data, Request $request): RedirectResponse
    {
        Gate::authorize('pair-runtimes');

        $this->approvePairing->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Approved. The computer connects in a few seconds.')]);

        return redirect()->route('runtimes.index');
    }

    /** Add Cursor Cloud, with a Cursor API key, as a place to run coding agents. */
    public function storeCursorCloud(AddCursorCloudData $data, Request $request): RedirectResponse
    {
        Gate::authorize($data->shared ? 'share-runtimes' : 'pair-runtimes');

        $this->addCursorCloud->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Cursor Cloud added.')]);

        return redirect()->route('runtimes.index');
    }

    /** Add an API machine: kviqi's server runs general agents on it with an OpenAI, OpenRouter or Anthropic key. */
    public function storeApi(AddApiRuntimeData $data, Request $request): RedirectResponse
    {
        Gate::authorize($data->shared ? 'share-runtimes' : 'pair-runtimes');

        $runtime = $this->addApiRuntime->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $runtime->name])]);

        return redirect()->route('runtimes.index');
    }

    /** Rename a runtime. */
    public function update(AiRuntime $runtime, RenameRuntimeData $data): RedirectResponse
    {
        Gate::authorize('update', $runtime);

        $this->renameRuntime->handle($runtime, $data);

        return redirect()->back();
    }

    /** Revoke a runtime. */
    public function destroy(AiRuntime $runtime): RedirectResponse
    {
        Gate::authorize('delete', $runtime);

        $this->revokeRuntime->handle($runtime);

        return redirect()->back();
    }

    /**
     * Make a one-time install token for the signed-in person, or for a shared
     * machine of their stack. It is flashed as `install_token` this once, for
     * the install command.
     */
    public function createInstallToken(CreateInstallTokenData $data, Request $request): RedirectResponse
    {
        Gate::authorize($data->shared ? 'share-runtimes' : 'pair-runtimes');

        Inertia::flash('install_token', $this->createInstallToken->handle($request->user(), $data)->toArray());

        return redirect()->route('runtimes.index');
    }

    /** The script behind `curl … | sh`, which installs kviqi on Linux or macOS. */
    public function installScript(Request $request): HttpResponse
    {
        return response($this->buildRuntimeInstallScript->handle($request->getSchemeAndHttpHost()))
            ->header('Content-Type', 'text/x-shellscript; charset=UTF-8');
    }

    /** The script behind `irm … | iex`, which installs kviqi on Windows. */
    public function windowsInstallScript(Request $request): HttpResponse
    {
        return response($this->buildWindowsInstallScript->handle($request->getSchemeAndHttpHost()))
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
