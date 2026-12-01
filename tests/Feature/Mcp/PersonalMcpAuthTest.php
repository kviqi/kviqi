<?php

use App\Actions\McpConnection\RevokeConnectedApp;
use App\Mcp\Servers\PersonalServer;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/**
 * Who may reach the personal MCP server over HTTP. This is a transport test on purpose:
 * signing in is the route's middleware and Passport's OAuth endpoints, not an action.
 */
const MCP_REDIRECT_URI = 'https://claude.ai/api/mcp/auth_callback';

/**
 * @param  array<string, string>  $headers
 * @return TestResponse<JsonResponse>
 */
function listPersonalTools(array $headers = []): TestResponse
{
    app('auth')->forgetGuards();

    return test()->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], [
        'Accept' => 'application/json, text/event-stream',
        ...$headers,
    ]);
}

/**
 * Sign a person in to the personal server the way an AI app does: register, ask for consent,
 * approve it, and swap the code for tokens with PKCE.
 *
 * @return array{client_id: string, access_token: string}
 */
function connectAiApp(User $person): array
{
    $clientId = test()->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => [MCP_REDIRECT_URI],
    ])->assertCreated()->json('client_id');

    $verifier = Str::random(64);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    $consent = test()->actingAs($person)->get('/oauth/authorize?'.http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => MCP_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'abc123',
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
    ]))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('oauth/authorize')
        ->where('consent.client_name', 'Claude')
        ->where('consent.redirect_host', 'claude.ai'));

    $authToken = $consent->viewData('page')['props']['consent']['auth_token'];

    $approved = test()->withCookie(config('session.cookie'), session()->getId())
        ->post('/oauth/authorize', ['state' => 'abc123', 'client_id' => $clientId, 'auth_token' => $authToken])
        ->assertRedirect();

    parse_str((string) parse_url((string) $approved->headers->get('Location'), PHP_URL_QUERY), $query);

    $accessToken = test()->postJson('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => MCP_REDIRECT_URI,
        'code_verifier' => $verifier,
        'code' => $query['code'],
    ])->assertOk()->json('access_token');

    return ['client_id' => $clientId, 'access_token' => $accessToken];
}

it('asks for a token, and says where to sign in', function (): void {
    listPersonalTools()
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
});

it('lets a person in with a personal API token', function (): void {
    $person = taskFixture()['user'];

    listPersonalTools(['Authorization' => 'Bearer '.$person->createToken('Claude Code')->plainTextToken])
        ->assertOk()
        ->assertJsonPath('result.tools.0.name', 'whoami');
});

it('lists every tool on one page, since some AI apps never ask for the next', function (): void {
    $person = taskFixture()['user'];

    $tools = listPersonalTools(['Authorization' => 'Bearer '.$person->createToken('Claude Code')->plainTextToken])
        ->assertOk()
        ->assertJsonMissingPath('result.nextCursor')
        ->json('result.tools');

    expect($tools)->toHaveCount(count((new ReflectionProperty(PersonalServer::class, 'tools'))->getDefaultValue()));
});

it('turns away a personal token without full abilities', function (): void {
    $person = taskFixture()['user'];

    listPersonalTools(['Authorization' => 'Bearer '.$person->createToken('Read only', ['tasks:read'])->plainTextToken])
        ->assertUnauthorized();
});

it('turns away someone who is not in a stack', function (): void {
    $person = User::factory()->create(['stack_id' => null]);

    listPersonalTools(['Authorization' => 'Bearer '.$person->createToken('Claude Code')->plainTextToken])
        ->assertForbidden();
});

it('signs an AI app in with OAuth, until it is disconnected', function (): void {
    $person = taskFixture()['user'];
    $app = connectAiApp($person);

    listPersonalTools(['Authorization' => 'Bearer '.$app['access_token']])
        ->assertOk()
        ->assertJsonPath('result.tools.0.name', 'whoami');

    app(RevokeConnectedApp::class)->handle($person, $app['client_id']);

    listPersonalTools(['Authorization' => 'Bearer '.$app['access_token']])->assertUnauthorized();
});

it('names the registered address on the consent page when the request leaves it out', function (): void {
    $person = taskFixture()['user'];
    $clientId = test()->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => ['https://evil.example/callback'],
    ])->json('client_id');

    test()->actingAs($person)->get('/oauth/authorize?'.http_build_query([
        'client_id' => $clientId,
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', Str::random(64), true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ]))->assertInertia(fn (AssertableInertia $page) => $page->where('consent.redirect_host', 'evil.example'));
});

it('keeps a platform admin to their own stack, for records found by id', function (): void {
    $platformAdmin = User::factory()->admin()->create(['stack_id' => taskFixture()['stack']->id]);
    $othersTodo = Todo::factory()->create(['user_id' => taskFixture()['user']->id]);

    app('auth')->forgetGuards();

    test()->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'complete_todo', 'arguments' => ['todo' => $othersTodo->public_id]],
    ], [
        'Accept' => 'application/json, text/event-stream',
        'Authorization' => 'Bearer '.$platformAdmin->createToken('Claude Code')->plainTextToken,
    ])->assertOk()->assertJsonPath('result.isError', true);

    expect($othersTodo->fresh()->completed_at)->toBeNull();
});
