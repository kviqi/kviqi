<?php

namespace App\Actions\AgentGateway;

use App\Actions\AgentConnection\Helpers\GrantedConnectionTools;
use App\Actions\AgentRuntime\Data\RunGatewayData;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Mcp\Servers\AgentGatewayServer;
use App\Models\AiConnectionTool;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use Illuminate\Support\Str;

class IssueRunToken
{
    public function __construct(
        private readonly GrantedConnectionTools $grantedConnectionTools,
    ) {}

    /**
     * Give an attempt of this run a run token for the tool gateway. Only its hash is stored,
     * so the returned plain token must go straight into the run's manifest. The run gets its
     * agent kind's tools, less any `AiRun::toolMode()` turns off; an unknown agent kind gets none.
     * A known kind also gets the outside tools that are on, granted to its agent or to the
     * attempt's runtime, by their gateway names.
     */
    public function handle(AiRunAttempt $attempt, AiRun $run): RunGatewayData
    {
        $token = Str::random(64);
        $tools = GatewayTool::values(array_values(array_filter(
            $run->agentKind()?->gatewayTools() ?? [],
            fn (GatewayTool $tool): bool => $run->toolMode($tool) !== RoutinePermission::Off,
        )));

        if ($run->agentKind() !== null) {
            $tools = [
                ...$tools,
                ...$this->grantedConnectionTools->handle($attempt)
                    ->map(fn (AiConnectionTool $tool): string => $tool->gateway_name)
                    ->all(),
            ];
        }

        AiRunToken::create([
            'attempt_id' => $attempt->id,
            'token_hash' => AiRunToken::hash($token),
            'tools' => $tools,
            'expires_at' => now()->addMinutes(AiRunToken::LIFETIME_MINUTES),
        ]);

        return new RunGatewayData(
            path: AgentGatewayServer::PATH,
            token: $token,
            tools: $tools,
        );
    }

    /**
     * Delete tokens past their lifetime. Run before issuing new ones, outside a claim's transaction.
     */
    public function pruneExpired(): void
    {
        AiRunToken::query()->where('expires_at', '<=', now())->delete();
    }
}
