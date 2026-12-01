<?php

namespace App\Models;

use App\Enums\ContainerType;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\SprintSeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $stack_id
 * @property string $public_id
 * @property string $name
 * @property int $status_set_id
 * @property int $length_days
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class SprintSeries extends Model
{
    /** @use HasFactory<SprintSeriesFactory> */
    use BelongsToStack, HasFactory;

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a sprint series by public id, scoped to the authenticated user's stack.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        if ($user->is_admin) {
            $series = static::withoutGlobalScope('stack')
                ->where('public_id', $value)
                ->first();

            return $series instanceof static ? $series : null;
        }

        $series = static::where('public_id', $value)
            ->where('stack_id', $user->stack_id)
            ->first();

        return $series instanceof static ? $series : null;
    }

    /**
     * @return BelongsTo<StatusSet, $this>
     */
    public function statusSet(): BelongsTo
    {
        return $this->belongsTo(StatusSet::class);
    }

    /**
     * Sprint container instances in this series.
     *
     * @return HasMany<Container, $this>
     */
    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    /**
     * The most recent sprint instance by sequence.
     *
     * @return HasOne<Container, $this>
     */
    public function latestSprint(): HasOne
    {
        return $this->hasOne(Container::class)
            ->where('type', ContainerType::Sprint->value)
            ->whereNotNull('series_sequence')
            ->latestOfMany('series_sequence');
    }

    /**
     * The active (non-ended) sprint instance, if any.
     *
     * @return HasOne<Container, $this>
     */
    public function currentSprint(): HasOne
    {
        return $this->hasOne(Container::class)
            ->where('type', ContainerType::Sprint->value)
            ->whereNotNull('series_sequence')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->where(function ($query): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now()->toDateString());
            })
            ->latestOfMany('series_sequence');
    }

    /**
     * The next planned sprint that starts in the future, if any.
     *
     * @return HasOne<Container, $this>
     */
    public function upcomingSprint(): HasOne
    {
        return $this->hasOne(Container::class)
            ->where('type', ContainerType::Sprint->value)
            ->whereNotNull('series_sequence')
            ->whereDate('start_date', '>', now()->toDateString())
            ->oldestOfMany('series_sequence');
    }

    /**
     * The required backlog container for this series.
     *
     * @return HasOne<Container, $this>
     */
    public function backlogContainer(): HasOne
    {
        return $this->hasOne(Container::class)->where('sprint_series_role', 'backlog');
    }
}
