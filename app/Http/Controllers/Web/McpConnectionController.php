<?php

namespace App\Http\Controllers\Web;

use App\Actions\McpConnection\GetMcpConnectionSettings;
use App\Actions\McpConnection\RevokeConnectedApp;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class McpConnectionController extends Controller
{
    public function __construct(
        private readonly GetMcpConnectionSettings $getMcpConnectionSettings,
        private readonly RevokeConnectedApp $revokeConnectedApp,
    ) {}

    /** Render the page about using kviqi from your own AI. */
    public function show(Request $request): Response
    {
        return Inertia::render('settings/connect-ai', [
            'settings' => $this->getMcpConnectionSettings->handle($request->user()),
        ]);
    }

    /** Sign one of the person's connected AI apps out. */
    public function revoke(string $client, Request $request): RedirectResponse
    {
        $this->revokeConnectedApp->handle($request->user(), $client);

        return redirect()->back();
    }
}
