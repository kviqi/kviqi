<?php

namespace App\Actions\User\Helpers;

use App\Enums\StackRole;
use App\Enums\UserKind;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates the user an agent or a connected tool writes as. It never signs in: its email is on the
 * reserved `.invalid` domain, already verified so nothing is mailed, and its password is random and
 * never known. It is a member of the stack, never an admin.
 */
class CreateSignInlessUser
{
    /**
     * @param  string  $publicId  the agent's or tool's public id, which makes the email unique
     *
     * @throws InvalidArgumentException when the kind is a person, who signs in
     */
    public function handle(UserKind $kind, int $stackId, string $name, ?string $avatarEmoji, string $publicId): User
    {
        $email = match ($kind) {
            UserKind::Agent => "agent-{$publicId}@agents.invalid",
            UserKind::Integration => "tool-{$publicId}@tools.invalid",
            UserKind::Human => throw new InvalidArgumentException('A person signs in, so they are not made here.'),
        };

        $user = new User;
        $user->forceFill([
            'stack_id' => $stackId,
            'stack_role' => StackRole::Member,
            'kind' => $kind,
            'is_admin' => false,
            'name' => $name,
            'avatar_emoji' => $avatarEmoji,
            'email' => Str::lower($email),
            'email_verified_at' => now(),
            'password' => Str::random(64),
        ])->save();

        return $user;
    }
}
