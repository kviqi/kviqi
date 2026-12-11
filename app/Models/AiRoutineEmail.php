<?php

namespace App\Models;

use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailStatus;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiRoutineEmailFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An email a routine's run sent: its answer to the addresses it delivers to, or one it wrote
 * with `send_email`, straight away or once approved. Every one is kept, with how sending went.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $routine_id
 * @property int|null $run_id
 * @property int|null $approval_id the approval it was sent on, if any
 * @property RoutineEmailSource $source
 * @property list<string> $to
 * @property string $subject
 * @property string|null $body Markdown as the agent wrote it; null for a delivery, whose body is the run's answer
 * @property RoutineEmailStatus $status
 * @property bool $used_shared_sender whether this email was sent via the server's shared mailer rather than the stack's own
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiRoutineEmail extends Model
{
    /** @use HasFactory<AiRoutineEmailFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => RoutineEmailSource::class,
            'status' => RoutineEmailStatus::class,
            'used_shared_sender' => 'boolean',
            'to' => 'array',
            'sent_at' => 'datetime',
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
