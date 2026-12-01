<?php

namespace App\Http\Controllers\Web;

use App\Actions\AgentConnection\AddConnection;
use App\Actions\AgentConnection\Data\ConnectionGrantData;
use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\Data\SetConnectionToolModeData;
use App\Actions\AgentConnection\DeleteConnection;
use App\Actions\AgentConnection\FinishConnectionSignIn;
use App\Actions\AgentConnection\GrantConnection;
use App\Actions\AgentConnection\Helpers\FindConnectionGrantee;
use App\Actions\AgentConnection\ListConnectionGrantees;
use App\Actions\AgentConnection\ListConnections;
use App\Actions\AgentConnection\RefreshConnectionTools;
use App\Actions\AgentConnection\RevokeConnection;
use App\Actions\AgentConnection\SetConnectionToolMode;
use App\Actions\AgentConnection\StartConnectionSignIn;
use App\Actions\AgentConnection\UpdateConnection;
use App\Enums\ConnectionAuth;
use App\Http\Controllers\Controller;
use App\Models\AiConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AgentConnectionController extends Controller
{
    public function __construct(
        private readonly ListConnections $listConnections,
        private readonly ListConnectionGrantees $listGrantees,
        private readonly AddConnection $addConnection,
        private readonly UpdateConnection $updateConnection,
        private readonly DeleteConnection $deleteConnection,
        private readonly RefreshConnectionTools $refreshTools,
        private readonly SetConnectionToolMode $setToolMode,
        private readonly FindConnectionGrantee $findGrantee,
        private readonly GrantConnection $grantConnection,
        private readonly RevokeConnection $revokeConnection,
        private readonly StartConnectionSignIn $startSignIn,
        private readonly FinishConnectionSignIn $finishSignIn,
    ) {}

    /** Render the stack's outside MCP connections for an admin to manage. */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-connections');

        return Inertia::render('stack-settings/connections', [
            'connections' => fn () => $this->listConnections->handle($request->user()),
            'grantees' => fn () => $this->listGrantees->handle($request->user()),
        ]);
    }

    /** Connect an outside MCP server. */
    /** Add a connection. One that signs in with OAuth goes straight on to its sign-in page. */
    public function store(SaveConnectionData $data, Request $request): RedirectResponse|SymfonyResponse
    {
        Gate::authorize('manage-connections');

        $connection = $this->addConnection->handle($request->user(), $data);

        return $connection->auth === ConnectionAuth::OAuth
            ? Inertia::location(route('connections.sign-in', $connection))
            : redirect()->back();
    }

    /** Go to an OAuth connection's sign-in page. */
    public function signIn(AiConnection $connection): SymfonyResponse
    {
        Gate::authorize('manage-connections');

        try {
            return $this->startSignIn->handle($connection);
        } catch (ValidationException $invalid) {
            Inertia::flash('toast', ['type' => 'error', 'message' => (string) collect($invalid->errors())->flatten()->first()]);

            return redirect()->route('connections.index');
        }
    }

    /** Back from an OAuth connection's sign-in page. */
    public function signInCallback(): RedirectResponse
    {
        Gate::authorize('manage-connections');

        try {
            $connection = $this->finishSignIn->handle();
        } catch (ValidationException $invalid) {
            Inertia::flash('toast', ['type' => 'error', 'message' => (string) collect($invalid->errors())->flatten()->first()]);

            return redirect()->route('connections.index');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Signed in to :name.', ['name' => $connection->name])]);

        return redirect()->route('connections.index');
    }

    /** Change a connection's name, address or token. */
    public function update(SaveConnectionData $data, AiConnection $connection): RedirectResponse
    {
        Gate::authorize('manage-connections');

        $this->updateConnection->handle($connection, $data);

        return redirect()->back();
    }

    /** Remove a connection. */
    public function destroy(AiConnection $connection): RedirectResponse
    {
        Gate::authorize('manage-connections');

        $this->deleteConnection->handle($connection);

        return redirect()->back();
    }

    /** Read a connection's tools again. */
    public function refresh(AiConnection $connection): RedirectResponse
    {
        Gate::authorize('manage-connections');

        $this->refreshTools->handle($connection);

        return redirect()->back();
    }

    /** Set what agents may do with one of a connection's tools: off, ask first or do it. */
    public function updateTool(SetConnectionToolModeData $data, AiConnection $connection): RedirectResponse
    {
        Gate::authorize('manage-connections');

        $this->setToolMode->handle($connection, $data);

        return redirect()->back();
    }

    /** Grant a connection to an agent or a runtime. */
    public function grant(ConnectionGrantData $data, AiConnection $connection, Request $request): RedirectResponse
    {
        Gate::authorize('manage-connections');

        $this->grantConnection->handle($request->user(), $connection, $this->findGrantee->handle($connection, $data));

        return redirect()->back();
    }

    /** Take a connection away from an agent or a runtime. */
    public function revoke(ConnectionGrantData $data, AiConnection $connection): RedirectResponse
    {
        $grantee = $this->findGrantee->handle($connection, $data);
        Gate::authorize('revoke-connection', [$connection, $grantee]);

        $this->revokeConnection->handle($connection, $grantee);

        return redirect()->back();
    }
}
