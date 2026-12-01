<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\StatusSetFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $stack_id
 * @property string $name
 * @property string $key
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class StatusSet extends Model
{
    /** @use HasFactory<StatusSetFactory> */
    use BelongsToStack, HasFactory;

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * Resolve a status set scoped to the authenticated user's stack.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        if ($user->is_admin) {
            $statusSet = static::withoutGlobalScope('stack')
                ->where($field ?? $this->getRouteKeyName(), $value)
                ->first();

            return $statusSet instanceof static ? $statusSet : null;
        }

        $statusSet = static::where($field ?? $this->getRouteKeyName(), $value)
            ->where('stack_id', $user->stack_id)
            ->first();

        return $statusSet instanceof static ? $statusSet : null;
    }

    /**
     * Statuses belonging to this set, ordered by sort_order.
     *
     * @return HasMany<Status, $this>
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(Status::class)->orderBy('sort_order');
    }

    /**
     * Containers using this status set.
     *
     * @return HasMany<Container, $this>
     */
    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }
}
