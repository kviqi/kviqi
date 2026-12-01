<?php

namespace Database\Seeders;

use App\Enums\StackRole;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class UserSeeder extends Seeder
{
    /**
     * Interactively seed a user.
     *
     * Prompts for name, email, and password in the terminal. Idempotent on
     * email: an existing user can be updated without duplicating the row.
     * is_admin is set via forceFill because the column is intentionally
     * excluded from $fillable for security.
     *
     * Usage: php artisan db:seed --class=UserSeeder
     */
    public function run(): void
    {
        $name = text(
            label: 'Name',
            required: true,
        );

        $email = text(
            label: 'Email',
            required: true,
            validate: fn (string $value) => Validator::make(
                ['email' => $value],
                ['email' => 'required|email'],
            )->errors()->first(),
        );

        $existingUser = User::where('email', $email)->first();
        $plainPassword = $this->resolvePassword($existingUser);

        $isAdmin = confirm(
            label: 'Grant admin access?',
            default: $existingUser?->is_admin ?? false,
        );

        $stack = Stack::query()->first() ?? Stack::create(['name' => 'Default Stack']);

        $user = User::firstOrNew(['email' => $email]);
        $user->stack_id = $stack->id;
        $user->name = $name;

        if ($plainPassword !== null) {
            $user->password = $plainPassword;
        }

        if (! $user->exists) {
            $user->email_verified_at = now();
            $user->stack_role = StackRole::Member;
        }

        $user->save();

        if ($user->is_admin !== $isAdmin) {
            $user->forceFill(['is_admin' => $isAdmin])->save();
        }

        $this->command->info($this->buildResultMessage($user, $existingUser, $plainPassword !== null, $isAdmin));
    }

    private function resolvePassword(?User $existingUser): ?string
    {
        if ($existingUser === null) {
            return password(
                label: 'Password',
                required: true,
                validate: ['password' => 'required|min:8'],
            );
        }

        if (! confirm(
            label: 'User already exists. Update password?',
            default: false,
        )) {
            return null;
        }

        return password(
            label: 'New password',
            required: true,
            validate: ['password' => 'required|min:8'],
        );
    }

    private function buildResultMessage(
        User $user,
        ?User $existingUser,
        bool $passwordUpdated,
        bool $isAdmin,
    ): string {
        if ($existingUser === null) {
            return sprintf(
                'User created: %s (name: %s%s)',
                $user->email,
                $user->name,
                $isAdmin ? ', admin' : '',
            );
        }

        $changes = array_filter([
            'name updated',
            $passwordUpdated ? 'password updated' : null,
            $isAdmin !== $existingUser->is_admin
                ? ($isAdmin ? 'promoted to admin' : 'admin access removed')
                : null,
        ]);

        if ($changes === []) {
            return "User {$user->email} already exists — no changes made.";
        }

        return sprintf(
            'User updated: %s (%s)',
            $user->email,
            implode(', ', $changes),
        );
    }
}
