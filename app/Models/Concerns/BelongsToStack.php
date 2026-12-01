<?php

namespace App\Models\Concerns;

use App\Models\Stack;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToStack
{
    public static function bootBelongsToStack(): void
    {
        static::addGlobalScope('stack', function (Builder $builder): void {
            $user = auth()->user();

            if ($user !== null && ! $user->is_admin && $user->hasStack()) {
                $builder->where(
                    $builder->qualifyColumn('stack_id'),
                    $user->stack_id,
                );
            }
        });
    }

    /**
     * The stack this model belongs to.
     *
     * @return BelongsTo<Stack, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }
}
