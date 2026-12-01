<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Helpers\ConnectionCredentials;
use App\Actions\AgentConnection\Helpers\ConnectionOAuth;
use App\Actions\AgentConnection\Helpers\ReadConnectionTools;
use App\Models\AiConnection;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Throwable;

class FinishConnectionSignIn
{
    public function __construct(
        private readonly ConnectionOAuth $oauth,
        private readonly ConnectionCredentials $credentials,
        private readonly RefreshConnectionTools $refreshConnectionTools,
    ) {}

    /**
     * Back from an OAuth connection's sign-in page: keep the tokens, encrypted, and read its
     * tools with them. Only the connection the admin started signing in to, in their stack, is
     * signed in. Callers check `manage-connections`.
     *
     * @throws ValidationException when no sign-in was started, or the server refused it
     */
    public function handle(): AiConnection
    {
        $publicId = Session::pull(StartConnectionSignIn::SESSION_KEY);
        $connection = is_string($publicId) ? AiConnection::query()->where('public_id', $publicId)->first() : null;

        if ($connection === null) {
            throw ValidationException::withMessages(['connection' => ['That sign-in wasn\'t started here, or it has expired. Start it again from the connection.']]);
        }

        try {
            $tokens = $this->oauth->exchange($connection);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages(['connection' => ["Signing in to {$connection->name} failed: ".ReadConnectionTools::reason($exception)]]);
        }

        $this->credentials->store($connection, $tokens);

        return $this->refreshConnectionTools->handle($connection);
    }
}
