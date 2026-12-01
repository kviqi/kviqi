<?php

namespace App\Actions\McpConnection;

use App\Actions\McpConnection\Helpers\ConnectedAppTokens;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

class RevokeConnectedApp
{
    public function __construct(
        private readonly ConnectedAppTokens $connectedAppTokens,
    ) {}

    /**
     * Sign an AI app out of the personal MCP server: revoke this person's access and refresh
     * tokens for it, so it has to ask for consent again. Other people's tokens for the
     * same app are untouched.
     */
    public function handle(User $user, string $clientId): void
    {
        DB::transaction(function () use ($user, $clientId): void {
            $this->connectedAppTokens->query($user)
                ->where('client_id', $clientId)
                ->with('refreshToken')
                ->get()
                ->each(function (Token $token): void {
                    $token->revoke();
                    $token->refreshToken?->revoke();
                });
        });
    }
}
