<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Helpers\ConnectionOAuth;
use App\Actions\AgentConnection\Helpers\ReadConnectionTools;
use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class StartConnectionSignIn
{
    /** The session key that holds the connection a sign-in is for, until its callback. */
    public const string SESSION_KEY = 'connections.oauth.signing_in';

    public function __construct(
        private readonly ConnectionOAuth $oauth,
    ) {}

    /**
     * Send a stack admin to an OAuth connection's sign-in page. Callers check
     * `manage-connections`.
     *
     * @throws ValidationException when it doesn't sign in with OAuth, or its server's sign-in can't be found
     */
    public function handle(AiConnection $connection): RedirectResponse
    {
        if ($connection->auth !== ConnectionAuth::OAuth) {
            throw ValidationException::withMessages(['connection' => ["{$connection->name} uses a token, not a sign-in."]]);
        }

        try {
            $redirect = $this->oauth->redirect($connection);
        } catch (ValidationException $invalid) {
            throw $invalid;
        } catch (Throwable $exception) {
            throw ValidationException::withMessages(['connection' => ["kviqi couldn't start signing in to {$connection->name}: ".ReadConnectionTools::reason($exception)]]);
        }

        Session::put(self::SESSION_KEY, $connection->public_id);

        return $redirect;
    }
}
