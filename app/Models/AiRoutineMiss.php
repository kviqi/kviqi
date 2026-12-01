<?php

namespace App\Models;

use App\Enums\RoutineMissReason;
use App\Models\Concerns\BelongsToStack;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A time a routine came due but was skipped, because it couldn't start in time: its agent's
 * machine was off, or its previous run was still going. It shows as Missed in its history.
 *
 * @property int $id
 * @property int $routine_id
 * @property int $stack_id
 * @property Carbon $due_at
 * @property RoutineMissReason $reason
 * @property Carbon $created_at
 */
#[Unguarded]
class AiRoutineMiss extends Model
{
    use BelongsToStack;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'reason' => RoutineMissReason::class,
        ];
    }

    /**
     * @return BelongsTo<AiRoutine, $this>
     */
    public function routine(): BelongsTo
    {
        return $this->belongsTo(AiRoutine::class, 'routine_id')->withTrashed();
    }
}
