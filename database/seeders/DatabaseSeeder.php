<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * No default seed data — use register + onboarding to create users and workspaces.
     *
     * Optional: php artisan db:seed --class=AdminUserSeeder
     */
    public function run(): void
    {
        //
    }
}
