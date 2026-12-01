<?php

namespace App\Actions\ApiRuntime;

use App\Actions\AgentConnection\Helpers\GrantedConnectionTools;
use App\Actions\AgentGateway\Helpers\ActForRunToken;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\AgentRuntime\Data\RunManifestData;
use App\Actions\AgentRuntime\Helpers\BuildHostedRunPrompt;
use App\Actions\AgentRuntime\Helpers\ReportHostedAttempt;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\AiSettings\Helpers\AiProviderCatalog;
use App\Actions\ApiRuntime\Helpers\ApiRunCost;
use App\Actions\ApiRuntime\Helpers\ApiRunGuard;
use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Actions\ApiRuntime\Helpers\ApiRunStopped;
use App\Actions\ApiRuntime\Helpers\ApiRunTool;
use App\Actions\ApiRuntime\Helpers\MeteredTextGateway;
use App\Ai\Agents\ApiRunAgent;
use App\Enums\AiProvider;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\ConnectionTool;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use Closure;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Laravel\Ai\Ai;
use Laravel\Ai\Providers\AnthropicProvider;
use Laravel\Ai\Providers\OpenAiProvider;
use Laravel\Ai\Providers\OpenRouterProvider;
use Laravel\Ai\Tools\McpServerTool;
use LogicException;
use Throwable;

/**
 * Runs a queued run on an API machine, on kviqi's own server: claims it as a runtime would, asks
 * the provider's model with the machine's key, and lets the model call the kviqi tools the run
 * is granted, in-process, until it answers or a limit stops it (`ApiRunGuard`). The answer is
 * reported as a runtime reports one, so it lands in the chat, on the task or with the routine.
 */
class RunApiAgent
{
    public function __construct(
        private readonly SyncRuntime $syncRuntime,
        private readonly BuildHostedRunPrompt $buildPrompt,
        private readonly ReportHostedAttempt $report,
        private readonly AiProviderCatalog $catalog,
        private readonly ApiRunCost $cost,
        private readonly ActForRunToken $actForRunToken,
        private readonly RunGatewayContext $gatewayContext,
        private readonly GrantedConnectionTools $grantedConnectionTools,
    ) {}

    public function handle(AiRun $run): void
    {
        $runtime = AiRuntime::withoutGlobalScopes()->find($run->runtime_id);
        $provider = $runtime?->apiProvider();
        if ($provider === null || $runtime->provider_key === null) {
            return;
        }

        $manifest = $this->syncRuntime->claimRun($runtime, $run);
        if ($manifest === null) {
            return;
        }

        $attempt = AiRunAttempt::withoutGlobalScopes()->where('public_id', $manifest->attempt)->firstOrFail();
        $model = $this->model($manifest, $runtime, $provider);
        $guard = new ApiRunGuard($attempt, $this->cost, $model, $this->costCap($run));
        $record = fn (string $type, array $payload) => $this->report->events($runtime, $attempt, [[$type, $payload]]);
        $providerName = 'kviqi-run-'.$run->public_id;

        $record('run.started', ['tool' => AddApiRuntime::TOOL, 'model' => $model]);

        try {
            $agent = new ApiRunAgent($this->buildPrompt->instructions($manifest), $this->tools($manifest, $guard, $record));
            $this->useProvider($providerName, $provider, $runtime->provider_key, $guard);

            $response = $agent->prompt(
                $this->buildPrompt->request($manifest),
                provider: $providerName,
                model: $model,
                timeout: ApiRunLimits::REQUEST_TIMEOUT_SECONDS,
            );

            $this->report->succeeded($runtime, $attempt, $this->summary($response->text), usage: $guard->report());
        } catch (ApiRunStopped $stopped) {
            if (! $stopped->wasCancelled()) {
                $this->report->failed($runtime, $attempt, $stopped->errorCode, $stopped->getMessage(), $guard->report());
            }
        } catch (Throwable $failure) {
            $this->report->failed($runtime, $attempt, 'api_failed', $this->failure($failure), $guard->report());
        } finally {
            Ai::purge($providerName);
            Config::set("ai.providers.{$providerName}", null);
            Auth::forgetUser();
        }
    }

    /**
     * The agent's own model, else the machine's default, else the provider's.
     */
    private function model(RunManifestData $manifest, AiRuntime $runtime, AiProvider $provider): string
    {
        $model = $manifest->agent['model'] ?? null;

        return is_string($model) && $model !== '' ? $model : ($runtime->defaultModel() ?? $this->catalog->defaultModel($provider));
    }

    private function costCap(AiRun $run): float
    {
        $cap = AiAgent::withoutGlobalScopes()->whereKey($run->agent_id)->value('run_cost_cap_usd');

        return is_numeric($cap) && $cap > 0 ? (float) $cap : ApiRunLimits::DEFAULT_COST_CAP_USD;
    }

    /**
     * kviqi's gateway tools the run's token grants, and the outside tools of the connections
     * granted to its agent or machine that are still on, acting for the run as the HTTP gateway
     * does (`ActForRunToken`, `AgentGatewayServer::boot()`).
     *
     * @param  Closure(string, array<string, mixed>): void  $record
     * @return list<ApiRunTool>
     */
    private function tools(RunManifestData $manifest, ApiRunGuard $guard, Closure $record): array
    {
        if ($manifest->gateway === null) {
            return [];
        }

        if ($this->actForRunToken->handle($manifest->gateway->token) === null) {
            return [];
        }

        $tools = [];
        foreach (AgentGatewayServer::TOOLS as $class) {
            $tool = app($class);
            if ($tool->shouldRegister()) {
                $tools[] = new ApiRunTool(new McpServerTool($tool), $guard, $record);
            }
        }

        $outsideTools = $this->gatewayContext->outsideToolNames();
        if ($outsideTools !== []) {
            foreach ($this->grantedConnectionTools->handle($this->gatewayContext->attempt(), $outsideTools) as $connectionTool) {
                $tools[] = new ApiRunTool(new McpServerTool(new ConnectionTool($connectionTool)), $guard, $record);
            }
        }

        return $tools;
    }

    /**
     * A provider for this run only: the provider's settings from `config/ai.php` with the
     * machine's key, and every step through the run's guard. The stack's own provider settings
     * (`ApplyStackAiCredentials`) are left alone, so other stacks' work on this worker never
     * sees the key. OpenAI is told not to store the run's responses.
     */
    private function useProvider(string $name, AiProvider $provider, string $key, ApiRunGuard $guard): void
    {
        Config::set("ai.providers.{$name}", [
            ...(array) config("ai.providers.{$provider->value}"),
            'key' => $key,
            ...($provider === AiProvider::OpenAI ? ['store' => false] : []),
        ]);

        $instance = Ai::textProvider($name);
        if (! $instance instanceof AnthropicProvider && ! $instance instanceof OpenAiProvider && ! $instance instanceof OpenRouterProvider) {
            throw new LogicException("An API machine can't use the {$provider->value} provider.");
        }

        $instance->useTextGateway(new MeteredTextGateway($instance->textGateway(), $guard));
    }

    private function summary(string $text): string
    {
        $text = trim($text);

        return $text === '' ? 'The agent finished without an answer.' : mb_substr($text, 0, 10000);
    }

    /**
     * What went wrong, for the run's page: the provider's status and message, never the request.
     */
    private function failure(Throwable $failure): string
    {
        if ($failure instanceof RequestException) {
            $message = $failure->response->json('error.message') ?? $failure->response->json('error');

            return mb_substr("The provider answered {$failure->response->status()}".(is_string($message) ? ": {$message}" : '.'), 0, 500);
        }

        report($failure);

        return mb_substr('The run failed: '.$failure->getMessage(), 0, 500);
    }
}
