<?php

namespace App\Models;

use Database\Factories\StackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property bool $routines_enabled whether routines start in this stack; stack admins turn it off
 * @property int $greptile_minimum_score the lowest Greptile score, out of 5, that approves a pull request
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name', 'public_id', 'routines_enabled', 'greptile_minimum_score'])]
#[UseFactory(StackFactory::class)]
class Stack extends Model
{
    /** @use HasFactory<StackFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'routines_enabled' => 'boolean',
            'greptile_minimum_score' => 'integer',
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a stack by public id, scoped to the authenticated user's stack.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        if ($user->is_admin) {
            $stack = static::where('public_id', $value)->first();

            return $stack instanceof static ? $stack : null;
        }

        if (! $user->hasStack()) {
            return null;
        }

        $stack = static::query()
            ->where('public_id', $value)
            ->where('id', $user->stack_id)
            ->first();

        return $stack instanceof static ? $stack : null;
    }

    /**
     * Users belonging to this stack.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<StackInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(StackInvite::class);
    }

    /**
     * Containers belonging to this stack.
     *
     * @return HasMany<Container, $this>
     */
    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    /**
     * Status sets belonging to this stack.
     *
     * @return HasMany<StatusSet, $this>
     */
    public function statusSets(): HasMany
    {
        return $this->hasMany(StatusSet::class);
    }

    /**
     * Teams belonging to this stack.
     *
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * BYOK AI settings for this stack.
     *
     * @return HasOne<StackAiSetting, $this>
     */
    public function aiSetting(): HasOne
    {
        return $this->hasOne(StackAiSetting::class);
    }
}
