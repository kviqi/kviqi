<?php

namespace App\Actions\User\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a sign-in. Only people sign in: agents and connected tools are users so they can write,
 * but they never sign in, whatever their password.
 */
class FindSignInPerson
{
    /**
     * The person with this email and password, or null. A wrong password, an unknown email and an
     * agent's or tool's email all give null, so a caller cannot tell them apart.
     */
    public function handle(string $email, string $password): ?User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! $user->isPerson() || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }
}
