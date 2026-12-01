<?php

namespace App\Actions\McpConnection;

use App\Actions\ApiToken\ListApiTokens;
use App\Actions\McpConnection\Data\ConnectedAppData;
use App\Actions\McpConnection\Data\McpConnectionSettingsData;
use App\Actions\McpConnection\Helpers\ConnectedAppTokens;
use App\Mcp\Servers\PersonalServer;
use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Passport\Token;

class GetMcpConnectionSettings
{
    public function __construct(
        private readonly ConnectedAppTokens $connectedAppTokens,
        private readonly ListApiTokens $listApiTokens,
    ) {}

    /**
     * The personal MCP server's address, the AI apps this person has connected, newest
     * first, and their API tokens.
     */
    public function handle(User $user): McpConnectionSettingsData
    {
        $connectedApps = $this->connectedAppTokens->query($user)
            ->with('client')
            ->get()
            ->groupBy('client_id')
            ->map(fn (Collection $tokens): ConnectedAppData => $this->connectedApp($tokens))
            ->sortByDesc('last_active_at')
            ->values()
            ->all();

        return new McpConnectionSettingsData(
            server_url: url(PersonalServer::PATH),
            connected_apps: $connectedApps,
            api_tokens: $this->listApiTokens->handle($user)->values()->all(),
        );
    }

    /**
     * @param  Collection<int, Token>  $tokens  one app's live tokens
     */
    private function connectedApp(Collection $tokens): ConnectedAppData
    {
        $token = $tokens->firstOrFail();

        return new ConnectedAppData(
            id: (string) $token->client_id,
            name: $token->client->name ?? 'An AI app',
            connected_at: $tokens->min('created_at')->toIso8601String(),
            last_active_at: $tokens->max('created_at')->toIso8601String(),
        );
    }
}
