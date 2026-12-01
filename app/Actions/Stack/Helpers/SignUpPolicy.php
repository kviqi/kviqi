<?php

namespace App\Actions\Stack\Helpers;

use App\Models\Stack;
use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SignUpPolicy
{
    /**
     * Whether the server is invite-only, from `app.signup`. Anything but "open" counts as
     * invite-only, so a typo in the setting closes sign-up rather than opening it.
     */
    private function isInviteOnly(): bool
    {
        return config('app.signup') !== 'open';
    }

    /**
     * On an invite-only server, only an email with a waiting invite may sign up.
     *
     * @throws ValidationException
     */
    public function ensureCanRegister(string $email): void
    {
        if (! $this->isInviteOnly()) {
            return;
        }

        $isInvited = StackInvite::query()
            ->where('email', strtolower($email))
            ->pending()
            ->exists();

        if (! $isInvited) {
            throw ValidationException::withMessages([
                'email' => ['Sign-up here is by invite only. Ask someone on your team to invite you.'],
            ]);
        }
    }

    /**
     * On an invite-only server, only a platform admin creates stacks, except the very
     * first one, so whoever installed the server can start.
     */
    public function canCreateStack(User $user): bool
    {
        return ! $this->isInviteOnly() || $user->is_admin || ! Stack::query()->exists();
    }

    /**
     * @throws ValidationException
     */
    public function ensureCanCreateStack(User $user): void
    {
        if (! $this->canCreateStack($user)) {
            throw ValidationException::withMessages([
                'stack_name' => ['New stacks can\'t be created here. Ask someone on your team to invite you.'],
            ]);
        }
    }
}
