<?php

namespace App\Models;

use App\Enums\AgentRunStatus;
use Database\Factories\AiRunAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One claim of a run by a runtime.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $run_id
 * @property int $runtime_id
 * @property int $lease_generation
 * @property AgentRunStatus $status
 * @property int $last_seq
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property string|null $provider_agent_id the agent a hosted runtime started for it, such as Cursor's
 * @property string|null $provider_run_id that agent's run
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiRunAttempt extends Model
{
    /** @use HasFactory<AiRunAttemptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AgentRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AiRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'run_id');
    }

    /**
     * @return BelongsTo<AiRuntime, $this>
     */
    public function runtime(): BelongsTo
    {
        return $this->belongsTo(AiRuntime::class, 'runtime_id');
    }
}
