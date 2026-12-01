<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Data\StackInviteData;
use App\Enums\UserKind;
use App\Models\StackInvite;
use App\Models\User;
use App\Notifications\StackInviteNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class InviteStackUser
{
    /** Invites a stack may send in an hour, so a stack can't use the server to send spam. */
    public const int INVITES_PER_HOUR = 20;

    /**
     * @throws ValidationException
     */
    public function handle(User $admin, InviteStackUserData $data): StackInviteData
    {
        if (! $admin->hasStack() || ! $admin->isStackAdmin()) {
            throw ValidationException::withMessages([
                'email' => ['Only stack administrators can invite users.'],
            ]);
        }

        $email = strtolower($data->email);

        $existingUsers = User::query()->whereEmailIn([$email])->get(['kind', 'stack_id']);

        if ($existingUsers->contains(fn (User $user): bool => $user->kind !== UserKind::Human)) {
            throw ValidationException::withMessages([
                'email' => ['Agents and connected tools cannot be invited.'],
            ]);
        }

        if ($existingUsers->contains('stack_id', $admin->stack_id)) {
            throw ValidationException::withMessages([
                'email' => ['This user is already a member of the workspace.'],
            ]);
        }

        $existingInvite = StackInvite::query()
            ->where('stack_id', $admin->stack_id)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->pending()
            ->first();

        if ($existingInvite !== null) {
            throw ValidationException::withMessages([
                'email' => ['An invitation has already been sent to this email.'],
            ]);
        }

        $rateLimitKey = 'stack-invites:'.$admin->stack_id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::INVITES_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => ['Your stack has sent a lot of invites in the last hour. Try again later.'],
            ]);
        }

        RateLimiter::hit($rateLimitKey, 3600);

        $invite = StackInvite::query()->updateOrCreate(
            [
                'stack_id' => $admin->stack_id,
                'email' => $email,
            ],
            [
                'invited_by' => $admin->id,
                'stack_role' => $data->stack_role,
                'expires_at' => now()->addDays(7),
                'accepted_at' => null,
            ],
        );

        Notification::route('mail', $email)->notify(new StackInviteNotification(
            stackName: $admin->stack->name,
            inviterName: $admin->name,
            expiresAt: $invite->expires_at,
            hasAccount: $existingUsers->isNotEmpty(),
        ));

        return StackInviteData::fromModel($invite);
    }
}
