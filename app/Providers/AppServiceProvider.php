<?php

namespace App\Providers;

use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\McpConnection\ShowOAuthConsent;
use App\Enums\BookmarkKind;
use App\Mcp\Access\PersonToolAccess;
use App\Mcp\Access\ToolAccess;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiRuntime;
use App\Models\AiRunToken;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\SprintSeries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AI apps sign in with the authorization code grant. Set before Passport registers its routes.
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->scoped(RunGatewayContext::class);
        $this->app->scoped(PersonToolAccess::class);

        // Tools act for the signed-in person, unless `RunGatewayContext::actFor()` accepted a run token.
        $this->app->scoped(ToolAccess::class, PersonToolAccess::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureApiDocs();
        $this->configureRateLimiting();
        $this->configureMorphMap();
        $this->configurePassport();
        $this->configureSsr();
    }

    /**
     * Render only the public pages on the server (front page, docs, changelog), so crawlers
     * that don't run JavaScript see their content; `resources/js/ssr.tsx` renders them. The
     * signed-in app stays client-rendered: its pages use browser APIs and aren't for crawlers.
     */
    protected function configureSsr(): void
    {
        Inertia::disableSsr(fn (): bool => ! request()->routeIs('home', 'changelog', 'docs.index', 'docs.show'));
    }

    /**
     * OAuth sign-in for the personal MCP server. Access tokens are short, refresh tokens keep
     * a connected AI app signed in for a month, and the consent page is an Inertia page.
     */
    protected function configurePassport(): void
    {
        Passport::tokensExpireIn(CarbonImmutable::now()->addHour());
        Passport::refreshTokensExpireIn(CarbonImmutable::now()->addDays(30));

        Passport::authorizationView(fn (array $parameters): Response => Inertia::render('oauth/authorize', [
            'consent' => app(ShowOAuthConsent::class)->handle($parameters['client'], $parameters['request'], $parameters['authToken']),
        ])->toResponse($parameters['request']));
    }

    /**
     * Name bookmark targets by their `BookmarkKind` value instead of the class name. Only the
     * bookmarkable models are mapped, so other morphs (such as Sanctum's tokenable) keep class names.
     */
    protected function configureMorphMap(): void
    {
        Relation::morphMap([
            BookmarkKind::Container->value => Container::class,
            BookmarkKind::Conversation->value => Conversation::class,
            BookmarkKind::SprintSeries->value => SprintSeries::class,
        ]);
    }

    /**
     * The tool gateway is limited per run token, or per address before a token is known. A
     * channel's webhook is limited per key, by its hash so the key is never a cache key.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('agent-gateway', function (Request $request): array {
            $token = $request->bearerToken();

            // Per IP as well, so a new random token per request doesn't get a fresh bucket each time.
            // The per-token limit comes last, so its numbers are the ones in the response headers.
            return [
                Limit::perMinute(600)->by('ip:'.$request->ip()),
                Limit::perMinute(120)->by($token === null ? 'ip-no-token:'.$request->ip() : 'run:'.AiRunToken::hash($token)),
            ];
        });

        // The personal MCP server is limited before sign-in, so bad tokens are limited too: per
        // address, and per token by its hash, so the token itself is never a cache key.
        RateLimiter::for('personal-mcp', function (Request $request): array {
            $token = $request->bearerToken();

            return [
                Limit::perMinute(600)->by('mcp-ip:'.$request->ip()),
                Limit::perMinute(120)->by($token === null ? 'mcp-no-token:'.$request->ip() : 'mcp-token:'.hash('sha256', $token)),
            ];
        });

        // Anyone may register an OAuth client or read the discovery documents, so they are limited per address.
        RateLimiter::for('mcp-oauth', fn (Request $request): Limit => Limit::perMinute(10)->by('mcp-oauth:'.$request->ip()));

        RateLimiter::for('channel-hook', function (Request $request): array {
            $key = $request->route('key') ?? $request->bearerToken();

            // Per IP as well, so guessing with a new key per request doesn't get a fresh bucket each time.
            return [
                Limit::perMinute(600)->by('hook-ip:'.$request->ip()),
                Limit::perMinute(60)->by(is_string($key) && $key !== '' ? 'hook:'.ConversationIntegration::hash($key) : 'hook-no-key:'.$request->ip()),
            ];
        });

        RateLimiter::for('github-webhook', function (Request $request): array {
            $repoId = $request->route('repositoryPublicId');

            return [
                Limit::perMinute(300)->by('github-hook-ip:'.$request->ip()),
                Limit::perMinute(120)->by(is_string($repoId) && $repoId !== '' ? 'github-hook-repo:'.hash('sha256', $repoId) : 'github-hook-unknown:'.$request->ip()),
            ];
        });
    }

    /**
     * Allow any authenticated user to view API docs in all environments.
     *
     * Scramble's RestrictedDocsAccess middleware checks this gate before rendering
     * /docs/api. Without it, docs are only visible in local env.
     */
    protected function configureApiDocs(): void
    {
        Gate::define('viewApiDocs', fn ($user) => true);
    }

    /**
     * Configure the authorization model.
     *
     * Gate::before grants admins unconditional access to every ability before
     * any policy or Gate definition is evaluated.
     *
     * Additional scalar Gate abilities are defined here for domains that do not
     * have a full policy. Structural CRUD is open to any stack member; user
     * management remains stack-admin-only until granular permissions exist.
     */
    protected function configureAuthorization(): void
    {
        // Admins can do everything — short-circuit all policy and Gate checks.
        Gate::before(function (User $user): ?bool {
            return $user->is_admin ? true : null;
        });

        // Teams — any stack member (platform admin bypasses via Gate::before).
        Gate::define('manage-teams', fn (User $user): bool => $user->hasStack());

        // Status Sets — any stack member (platform admin bypasses via Gate::before).
        Gate::define('manage-status-sets', fn (User $user): bool => $user->hasStack());

        // Stack users — stack admin only (platform admin bypasses via Gate::before).
        Gate::define('manage-stack-users', fn (User $user): bool => $user->isStackAdmin());

        // Stack AI / standup BYOK — stack admin only.
        Gate::define('manage-stack-ai', fn (User $user): bool => $user->isStackAdmin());

        // Stack GitHub read token — stack admin only.
        Gate::define('manage-stack-github', fn (User $user): bool => $user->isStackAdmin());

        // Stack outgoing mail settings (SMTP / Resend) — stack admin only.
        Gate::define('manage-stack-mail', fn (User $user): bool => $user->isStackAdmin());

        // Exporting everything in the stack — stack admin only. Anyone can export their own data.
        Gate::define('export-stack', fn (User $user): bool => $user->isStackAdmin());

        // Runtimes — any stack member can pair a machine of their own.
        Gate::define('pair-runtimes', fn (User $user): bool => $user->hasStack());

        // Shared runtimes — stack admin only, since their login runs everyone's shared agents.
        Gate::define('share-runtimes', fn (User $user): bool => $user->isStackAdmin());

        // Personality presets — stack admin only; everyone in the stack picks from them.
        Gate::define('manage-personality-presets', fn (User $user): bool => $user->isStackAdmin());

        // Run standup — any stack member (feature still checks stack settings).
        Gate::define('run-standup', fn (User $user): bool => $user->hasStack());

        // Turning routines on or off for the stack — stack admin only.
        Gate::define('manage-stack-routines', fn (User $user): bool => $user->isStackAdmin());

        // Outside MCP connections and who they are granted to — stack admin only, since one login serves every agent it is granted to.
        Gate::define('manage-connections', fn (User $user): bool => $user->isStackAdmin());

        // Taking a connection away — a stack admin, or the owner of the agent it is taken from. Never a
        // guest, even one who owned the agent before they became a guest.
        Gate::define('revoke-connection', fn (User $user, AiConnection $connection, AiAgent|AiRuntime $grantee): bool => (int) $connection->stack_id === (int) $user->stack_id
            && $user->canUseStackTools()
            && ($user->isStackAdmin() || ($grantee instanceof AiAgent && (int) $grantee->owner_user_id === (int) $user->id)));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
