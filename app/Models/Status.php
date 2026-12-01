<?php

namespace App\Models;

use App\Enums\StatusType;
use Database\Factories\StatusFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $status_set_id
 * @property string $key
 * @property string $name
 * @property string|null $color
 * @property int $sort_order
 * @property StatusType $type
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class Status extends Model
{
    /** @use HasFactory<StatusFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StatusType::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * Resolve a status scoped to the authenticated user's stack via its status set.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $query = static::query()->where($field ?? $this->getRouteKeyName(), $value);

        if ($user->is_admin) {
            return $query->first();
        }

        return $query
            ->whereHas('statusSet', fn ($statusSetQuery) => $statusSetQuery
                ->withoutGlobalScope('stack')
                ->where('stack_id', $user->stack_id))
            ->first();
    }

    /**
     * The status set this status belongs to.
     *
     * @return BelongsTo<StatusSet, $this>
     */
    public function statusSet(): BelongsTo
    {
        return $this->belongsTo(StatusSet::class);
    }

    /**
     * Tasks currently holding this status.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Secondary placements currently holding this status.
     *
     * @return HasMany<TaskContainerPlacement, $this>
     */
    public function taskContainerPlacements(): HasMany
    {
        return $this->hasMany(TaskContainerPlacement::class);
    }
}
