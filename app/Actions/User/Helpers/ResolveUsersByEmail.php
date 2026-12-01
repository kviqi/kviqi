<?php

namespace App\Actions\User\Helpers;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveUsersByEmail
{
    /**
     * The ids of the people and agents with these emails. A connected tool's user is never
     * assigned or added, so its email counts as invalid.
     *
     * @param  array<int, string>|null  $emails
     * @return array<int, int>|null
     *
     * @throws ValidationException
     */
    public function handle(User $user, ?array $emails, string $field = 'assignee_emails'): ?array
    {
        if ($emails === null) {
            return null;
        }

        if ($emails === []) {
            return [];
        }

        $query = User::query()->whereIn('email', $emails)->withoutIntegrations();

        if (! $user->is_admin) {
            $query->where('stack_id', $user->stack_id);
        }

        $resolvedUsers = $query->get();

        if ($resolvedUsers->count() !== count($emails)) {
            throw ValidationException::withMessages([
                $field => ['One or more users are invalid for this stack.'],
            ]);
        }

        return $resolvedUsers->pluck('id')->all();
    }
}
