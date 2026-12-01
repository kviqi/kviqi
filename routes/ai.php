<?php

use App\Http\Middleware\MarkKviqiInUse;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Servers\PersonalServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Mcp::web(AgentGatewayServer::PATH, AgentGatewayServer::class)
    ->middleware(['throttle:agent-gateway', 'run-token'])
    ->name('mcp.agents');

// OAuth discovery and dynamic client registration, so an AI app can sign in to the personal server.
Route::middleware('throttle:mcp-oauth')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web(PersonalServer::PATH, PersonalServer::class)
    ->middleware(['throttle:personal-mcp', 'auth:sanctum,api', 'personal-mcp', MarkKviqiInUse::class])
    ->name('mcp.personal');
