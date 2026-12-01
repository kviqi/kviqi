<?php

namespace App\Models;

use Database\Factories\ProjectNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * A note on a project's notice board, which everyone on the project sees.
 *
 * @property int $id
 * @property string $public_id
 * @property int $container_id
 * @property int $user_id
 * @property string $body
 * @property Carbon|null $pinned_at
 * @property Carbon|null $edited_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class ProjectNote extends Model
{
    /** @use HasFactory<ProjectNoteFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pinned_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * Scout database engine columns, as for task comments.
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['public_id'])]
    public function toSearchableArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'body' => $this->body,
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
     * Resolve a note only when its project is one the signed-in person can see.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        $note = static::query()->with('container')->where('public_id', $value)->first();

        if ($note === null || $note->container === null) {
            return null;
        }

        return $note->container->resolveRouteBinding($note->container->public_id) !== null ? $note : null;
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * The person who posted it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ProjectNoteReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(ProjectNoteReaction::class);
    }
}
