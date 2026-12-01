<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Enums\RoutinePermission;
use App\Models\AiConnectionGrant;
use App\Models\AiConnectionTool;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use Illuminate\Support\Collection;

/**
 * The outside tools an attempt of a run may use: those an admin left on, of the connections
 * granted to the run's agent or to the runtime the attempt runs on, in the run's stack.
 */
class GrantedConnectionTools
{
    /**
     * @param  list<string>|null  $gatewayNames  only these, such as those a run's token grants
     * @return Collection<int, AiConnectionTool> with `connection`
     */
    public function handle(AiRunAttempt $attempt, ?array $gatewayNames = null): Collection
    {
        return $this->forRun($attempt->run, $attempt->runtime_id, $gatewayNames);
    }

    /**
     * The same for a run on a runtime, such as when someone approves a call it proposed.
     *
     * @param  list<string>|null  $gatewayNames
     * @return Collection<int, AiConnectionTool> with `connection`
     */
    public function forRun(AiRun $run, ?int $runtimeId, ?array $gatewayNames = null): Collection
    {
        return AiConnectionTool::query()
            ->with(['connection' => fn ($connection) => $connection->withoutGlobalScope('stack')])
            ->where('mode', '!=', RoutinePermission::Off->value)
            ->when($gatewayNames !== null, fn ($tools) => $tools->whereIn('gateway_name', $gatewayNames))
            ->whereIn('connection_id', AiConnectionGrant::query()
                ->reaching($run->agent_id, $runtimeId)
                ->whereHas('connection', fn ($connection) => $connection->withoutGlobalScope('stack')->where('stack_id', $run->stack_id))
                ->select('connection_id'))
            ->orderBy('gateway_name')
            ->get();
    }
}
