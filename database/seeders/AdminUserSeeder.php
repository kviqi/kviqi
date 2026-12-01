<?php

namespace Database\Seeders;

use App\Enums\StackRole;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class AdminUserSeeder extends Seeder
{
    /**
     * Interactively seed an admin user.
     *
     * Prompts for name, email, and password in the terminal. Idempotent on
     * email: an existing user is promoted to admin instead of duplicated.
     * is_admin is set via forceFill because the column is intentionally
     * excluded from $fillable for security.
     *
     * Usage: php artisan db:seed --class=AdminUserSeeder
     */
    public function run(): void
    {
        $name = text(
            label: 'Admin name',
            required: true,
        );

        $email = text(
            label: 'Admin email',
            required: true,
            validate: fn (string $value) => Validator::make(
                ['email' => $value],
                ['email' => 'required|email'],
            )->errors()->first(),
        );

        $password = password(
            label: 'Admin password',
            required: true,
            validate: ['password' => 'required|min:8'],
        );

        $stack = Stack::query()->first() ?? Stack::factory()->create(['name' => 'Default Stack']);

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'stack_id' => $stack->id,
                'stack_role' => StackRole::Admin,
                'name' => $name,
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );

        if (! $user->wasRecentlyCreated) {
            $user->name = $name;
            $user->save();
        }

        if (! $user->is_admin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        $this->command->info(
            $user->wasRecentlyCreated
                ? "Admin user created: {$user->email} (name: {$user->name})"
                : "User {$user->email} already existed — promoted to admin, name updated, password unchanged.",
        );
    }
}
