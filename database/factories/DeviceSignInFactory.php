<?php

namespace Database\Factories;

use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\DeviceSignIn;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceSignIn>
 */
class DeviceSignInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_name' => 'Laptop '.uniqid(),
            'device_code_hash' => DeviceCodes::hash(Str::random(64)),
            'user_code' => Str::upper(Str::random(8)),
            'expires_at' => now()->addMinutes(10),
        ];
    }

    /**
     * A sign-in whose plain device code is known, so a test can poll it.
     */
    public function withDeviceCode(string $deviceCode): static
    {
        return $this->state(fn (array $attributes) => [
            'device_code_hash' => DeviceCodes::hash($deviceCode),
        ]);
    }

    /**
     * A sign-in this person has approved.
     */
    public function approvedBy(User $approver): static
    {
        return $this->state(fn (array $attributes) => [
            'approved_by' => $approver->id,
        ]);
    }

    /**
     * A sign-in whose code ran out.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
