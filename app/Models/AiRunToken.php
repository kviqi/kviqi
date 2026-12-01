<?php

namespace App\Models;

use App\Enums\AgentRunStatus;
use App\Models\Concerns\HashesToken;
use Database\Factories\AiRunTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A short-lived credential that lets one attempt of a run call the tool gateway.
 * Only its hash is stored; the plain token is only ever in the run's manifest.
 *
 * @property int $id
 * @property int $attempt_id
 * @property string $token_hash
 * @property list<string> $tools
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Hidden(['token_hash'])]
#[Unguarded]
class AiRunToken extends Model
{
    /** @use HasFactory<AiRunTokenFactory> */
    use HasFactory, HashesToken;

    /**
     * The daemon stops a run after 10 minutes, so this covers a full run with slack.
     */
    public const int LIFETIME_MINUTES = 20;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tools' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Tokens that still work: not expired, their attempt and run are still running,
     * and the attempt's machine has not been revoked. A finished, cancelled or fenced
     * attempt has finished_at set.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query
            ->where('expires_at', '>', now())
            ->whereHas('attempt', fn (Builder $attempt) => $attempt
                ->whereNull('finished_at')
                ->where('status', AgentRunStatus::Running)
                ->whereHas('runtime', fn (Builder $runtime) => $runtime
                    ->withoutGlobalScope('stack')
                    ->whereNull('revoked_at'))
                ->whereHas('run', fn (Builder $run) => $run
                    ->withoutGlobalScope('stack')
                    ->where('status', AgentRunStatus::Running)));
    }

    /**
     * @return BelongsTo<AiRunAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AiRunAttempt::class, 'attempt_id');
    }
}
