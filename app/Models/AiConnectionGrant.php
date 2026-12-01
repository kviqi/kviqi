<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A connection granted to one agent, or to a runtime so every agent running there gets it.
 * Exactly one of `agent_id` and `runtime_id` is set.
 *
 * @property int $id
 * @property int $connection_id
 * @property int|null $agent_id
 * @property int|null $runtime_id
 * @property int|null $granted_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiConnectionGrant extends Model
{
    /**
     * The column that holds this grantee.
     */
    public static function columnFor(AiAgent|AiRuntime $grantee): string
    {
        return $grantee instanceof AiAgent ? 'agent_id' : 'runtime_id';
    }

    /**
     * Grants that reach a run of this agent on this runtime.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeReaching(Builder $query, int $agentId, ?int $runtimeId): Builder
    {
        return $query->where(fn (Builder $grants) => $grants
            ->where('agent_id', $agentId)
            ->when($runtimeId !== null, fn (Builder $onRuntime) => $onRuntime->orWhere('runtime_id', $runtimeId)));
    }

    /**
     * @return BelongsTo<AiConnection, $this>
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(AiConnection::class, 'connection_id');
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id');
    }

    /**
     * @return BelongsTo<AiRuntime, $this>
     */
    public function runtime(): BelongsTo
    {
        return $this->belongsTo(AiRuntime::class, 'runtime_id');
    }
}
