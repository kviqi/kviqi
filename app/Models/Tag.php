<?php

namespace App\Models;

use App\Enums\TagColor;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Unguarded]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['color' => TagColor::class];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        return static::query()
            ->where('public_id', $value)
            ->when(! $user->is_admin, fn ($query) => $query->where('stack_id', $user->stack_id))
            ->first();
    }

    /** @return BelongsTo<Stack, $this> */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }

    /** @return BelongsTo<Container, $this> */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /** @return BelongsToMany<Task, $this> */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_tags');
    }
}
