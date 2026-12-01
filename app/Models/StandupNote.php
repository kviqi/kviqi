<?php

namespace App\Models;

use App\Enums\StandupNoteStatus;
use Database\Factories\StandupNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A generated standup digest for a single user run.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $user_id
 * @property StandupNoteStatus $status
 * @property Carbon $period_start
 * @property Carbon|null $ran_at
 * @property list<array{title: string, detail: string}>|null $pointers
 * @property string|null $error_message
 * @property string|null $job_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class StandupNote extends Model
{
    /** @use HasFactory<StandupNoteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StandupNoteStatus::class,
            'period_start' => 'datetime',
            'ran_at' => 'datetime',
            'pointers' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Stack, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
