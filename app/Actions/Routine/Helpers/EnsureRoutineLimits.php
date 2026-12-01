<?php

namespace App\Actions\Routine\Helpers;

use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EnsureRoutineLimits
{
    /**
     * The most active routines one person may have.
     */
    public const int MAX_ACTIVE_PER_PERSON = 10;

    /**
     * The most active routines a stack may have.
     */
    public const int MAX_ACTIVE_PER_STACK = 50;

    /**
     * Check that the owner may have one more active routine. Call inside a transaction: the
     * stack's row is locked, so two at once can't both pass.
     *
     * @throws ValidationException
     */
    public function handle(User $owner, ?AiRoutine $except = null): void
    {
        Stack::query()->whereKey($owner->stack_id)->lockForUpdate()->first(['id']);

        $counts = AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $owner->stack_id)
            ->where('status', RoutineStatus::Active)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->id))
            ->toBase()
            ->selectRaw('count(*) as in_stack, coalesce(sum(case when owner_user_id = ? then 1 else 0 end), 0) as own', [$owner->id])
            ->first();

        if ((int) $counts->own >= self::MAX_ACTIVE_PER_PERSON) {
            throw ValidationException::withMessages([
                'routine' => ['You already have '.self::MAX_ACTIVE_PER_PERSON.' active routines, which is the most you can have. Pause or delete one first.'],
            ]);
        }

        if ((int) $counts->in_stack >= self::MAX_ACTIVE_PER_STACK) {
            throw ValidationException::withMessages([
                'routine' => ['This workspace already has '.self::MAX_ACTIVE_PER_STACK.' active routines, which is the most it can have. Pause or delete one first.'],
            ]);
        }
    }

    /**
     * @throws ValidationException when routines are turned off for the owner's stack
     */
    public function ensureEnabled(User $owner): void
    {
        if (! (bool) Stack::query()->whereKey($owner->stack_id)->value('routines_enabled')) {
            throw ValidationException::withMessages([
                'routine' => ['Routines are turned off for this workspace. A stack admin can turn them on in stack settings.'],
            ]);
        }
    }
}
