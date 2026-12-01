<?php

namespace App\Models;

use App\Enums\RoutineChangeKind;
use App\Models\Concerns\BelongsToStack;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One change to a routine, for its change log: who made it (null when kviqi did, such as
 * pausing it after failed runs) and, for an update, which fields changed.
 *
 * @property int $id
 * @property int $routine_id
 * @property int $stack_id
 * @property int|null $user_id
 * @property int|null $run_id the agent run that proposed the change, when one did
 * @property RoutineChangeKind $change
 * @property array<string, mixed>|null $details
 * @property Carbon $created_at
 */
#[Unguarded]
class AiRoutineChange extends Model
{
    use BelongsToStack;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change' => RoutineChangeKind::class,
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
