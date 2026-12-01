<?php

namespace App\Models;

use App\Enums\ContainerBriefStatus;
use Database\Factories\ContainerBriefFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A generated status brief for every task in one container.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $container_id
 * @property int $user_id
 * @property ContainerBriefStatus $status
 * @property Carbon|null $ran_at
 * @property array<string, mixed>|null $summary
 * @property string|null $error_message
 * @property string|null $job_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ContainerBrief extends Model
{
    /** @use HasFactory<ContainerBriefFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContainerBriefStatus::class,
            'ran_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
