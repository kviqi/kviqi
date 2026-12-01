<?php

use App\Actions\AgentConnection\AddConnection;
use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\FinishConnectionSignIn;
use App\Actions\AgentConnection\Helpers\ConnectionCredentials;
use App\Actions\AgentConnection\Helpers\ConnectionOAuth;
use App\Actions\AgentConnection\StartConnectionSignIn;
use App\Actions\AgentConnection\UpdateConnection;
use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Laravel\Mcp\Client\OAuth\TokenSet;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Stands in for the OAuth server: signing in returns `$tokens`, and renewing returns `$renewed`
 * or throws it.
 */
function fakeConnectionOAuth(TokenSet $tokens, TokenSet|Throwable|null $renewed = null): object
{
    $fake = new class($tokens, $renewed) extends ConnectionOAuth
    {
        /** @var list<string> */
        public array $refreshedWith = [];

        public function __construct(private readonly TokenSet $tokens, private readonly TokenSet|Throwable|null $renewed) {}

        public function redirect(AiConnection $connection): RedirectResponse
        {
            return new RedirectResponse('https://auth.example.com/authorize?client_id=kviqi');
        }

        public function exchange(AiConnection $connection): TokenSet
        {
            return $this->tokens;
        }

        public function refresh(AiConnection $connection, string $refreshToken): TokenSet
        {
            $this->refreshedWith[] = $refreshToken;

            if ($this->renewed instanceof Throwable) {
                throw $this->renewed;
            }

            return $this->renewed ?? throw new RuntimeException('No renewal expected.');
        }
    };

    app()->instance(ConnectionOAuth::class, $fake);

    return $fake;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function addOAuthConnection(array $fixture): AiConnection
{
    return app(AddConnection::class)->handle($fixture['admin'], SaveConnectionData::from([
        'name' => 'Contracts',
        'url' => 'https://contracts.example.com/mcp',
        'oauth' => true,
    ]));
}

function signInTokens(?int $expiresAt = null, ?string $refreshToken = 'refresh-1'): TokenSet
{
    return new TokenSet(accessToken: 'access-1', refreshToken: $refreshToken, expiresAt: $expiresAt ?? now()->addHour()->getTimestamp(), clientId: 'client-1');
}

describe('signing in to a connection with OAuth', function (): void {
    it('saves a connection to sign in to, before its tools can be read', function (): void {
        $fixture = connectionFixture();

        $connection = addOAuthConnection($fixture);

        expect($connection->auth)->toBe(ConnectionAuth::OAuth)
            ->and($connection->oauth)->toBeNull()
            ->and($connection->tools()->count())->toBe(0)
            ->and($connection->refresh_error)->toBe('Sign in to read its tools.');
    });

    it('sends the admin to the sign-in page, and keeps the tokens encrypted when they come back', function (): void {
        $fixture = connectionFixture();
        fakeConnectionOAuth(signInTokens());
        $connection = addOAuthConnection($fixture);

        $redirect = app(StartConnectionSignIn::class)->handle($connection);
        $signedIn = app(FinishConnectionSignIn::class)->handle();

        expect($redirect->getTargetUrl())->toStartWith('https://auth.example.com/authorize')
            ->and($signedIn->is($connection))->toBeTrue()
            ->and($signedIn->fresh()->oauth['access_token'])->toBe('access-1')
            ->and($signedIn->fresh()->refresh_error)->toBeNull()
            ->and($signedIn->tools()->pluck('name')->sort()->values()->all())->toBe(['cancel_order', 'search_orders'])
            ->and(DB::table('ai_connections')->where('id', $connection->id)->value('oauth'))->not->toContain('access-1');
    });

    it('refuses a callback for a sign-in it didn\'t start', function (): void {
        connectionFixture();
        fakeConnectionOAuth(signInTokens());
        Session::forget(StartConnectionSignIn::SESSION_KEY);

        expectValidationError(fn () => app(FinishConnectionSignIn::class)->handle(), 'connection');
    });

    it('doesn\'t sign in to a connection that uses a token', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);

        expectValidationError(fn () => app(StartConnectionSignIn::class)->handle($connection), 'connection');
    });
});

describe('editing a connection that signs in with OAuth', function (): void {
    it('keeps its sign-in at the same address, and drops it at a new one', function (): void {
        $fixture = connectionFixture();
        fakeConnectionOAuth(signInTokens());
        $connection = addOAuthConnection($fixture);
        app(ConnectionCredentials::class)->store($connection, signInTokens());

        app(UpdateConnection::class)->handle($connection, SaveConnectionData::from(['name' => 'Contract archive', 'url' => $connection->url]));
        expect($connection->fresh()->name)->toBe('Contract archive')
            ->and($connection->fresh()->oauth)->not->toBeNull()
            ->and($connection->tools()->count())->toBe(2);

        app(UpdateConnection::class)->handle($connection->fresh(), SaveConnectionData::from(['name' => 'Contract archive', 'url' => 'https://other.example.com/mcp']));
        expect($connection->fresh()->oauth)->toBeNull()
            ->and($connection->fresh()->refresh_error)->toBe('Sign in to read its tools.');
    });
});

describe('the token kviqi sends', function (): void {
    it('is the access token while it is fresh', function (): void {
        $fixture = connectionFixture();
        $oauth = fakeConnectionOAuth(signInTokens());
        $connection = addOAuthConnection($fixture);
        app(ConnectionCredentials::class)->store($connection, signInTokens());

        expect(app(ConnectionCredentials::class)->token($connection))->toBe('access-1')
            ->and($oauth->refreshedWith)->toBe([]);
    });

    it('is renewed shortly before it expires, keeping the refresh token when no new one comes', function (): void {
        $fixture = connectionFixture();
        $oauth = fakeConnectionOAuth(signInTokens(), new TokenSet(accessToken: 'access-2', expiresAt: now()->addHour()->getTimestamp()));
        $connection = addOAuthConnection($fixture);
        app(ConnectionCredentials::class)->store($connection, signInTokens(expiresAt: now()->addSeconds(10)->getTimestamp()));

        expect(app(ConnectionCredentials::class)->token($connection))->toBe('access-2')
            ->and($oauth->refreshedWith)->toBe(['refresh-1'])
            ->and($connection->fresh()->oauth['refresh_token'])->toBe('refresh-1')
            ->and($connection->fresh()->oauth['client_id'])->toBe('client-1');
    });

    it('says to sign in again when it can\'t be renewed', function (): void {
        $fixture = connectionFixture();
        fakeConnectionOAuth(signInTokens(), new RuntimeException('invalid_grant'));
        $connection = addOAuthConnection($fixture);
        app(ConnectionCredentials::class)->store($connection, signInTokens(expiresAt: now()->subMinute()->getTimestamp()));

        app(ConnectionCredentials::class)->token($connection);

        expect($connection->fresh()->refresh_error)->toBe('Signing in again is needed: invalid_grant');
    });

    it('is the bearer token for a connection that uses one', function (): void {
        $fixture = connectionFixture();

        expect(app(ConnectionCredentials::class)->token(addShippingConnection($fixture)))->toBe('ship-secret');
    });
});
