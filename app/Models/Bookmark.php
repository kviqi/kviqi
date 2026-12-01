<?php

namespace App\Models;

use App\Enums\BookmarkKind;
use App\Enums\BookmarkTab;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\BookmarkFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Something a person keeps at the top of their sidebar: a container (or one of a project's tabs),
 * a sprint series' latest sprint, or a conversation. Bookmarks are personal and belong to the
 * stack the person was in when they made them. The morph type is a `BookmarkKind` value, through
 * the morph map in `AppServiceProvider`.
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int $stack_id
 * @property string $bookmarkable_type
 * @property int $bookmarkable_id
 * @property string $tab a `BookmarkTab` value, or an empty string for the target's own page
 * @property int $sort_order
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class Bookmark extends Model
{
    /** @use HasFactory<BookmarkFactory> */
    use BelongsToStack, HasFactory;

    public function kind(): BookmarkKind
    {
        return BookmarkKind::from($this->bookmarkable_type);
    }

    /**
     * The project tab the bookmark opens, or null for the target's own page.
     */
    public function tab(): ?BookmarkTab
    {
        return $this->tab === '' ? null : BookmarkTab::tryFrom($this->tab);
    }

    /**
     * This person's bookmarks in the stack they are in now, whoever is signed in.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query
            ->withoutGlobalScope('stack')
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id);
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve only a bookmark of the signed-in user. Nobody else can see someone's bookmarks, so
     * others get a 404.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $bookmark = static::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $value)
            ->where('user_id', $user->id)
            ->first();

        return $bookmark instanceof static ? $bookmark : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The bookmarked container, sprint series or conversation.
     *
     * @return MorphTo<Model, $this>
     */
    public function bookmarkable(): MorphTo
    {
        return $this->morphTo();
    }
}
