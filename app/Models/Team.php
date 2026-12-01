<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\TeamFactory;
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
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use BelongsToStack, HasFactory;

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * Resolve a team scoped to the authenticated user's stack.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        if ($user->is_admin) {
            $team = static::withoutGlobalScope('stack')
                ->where($field ?? $this->getRouteKeyName(), $value)
                ->first();

            return $team instanceof static ? $team : null;
        }

        $team = static::where($field ?? $this->getRouteKeyName(), $value)
            ->where('stack_id', $user->stack_id)
            ->first();

        return $team instanceof static ? $team : null;
    }

    /**
     * Tasks that belong to this team.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
