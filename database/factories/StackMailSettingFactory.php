<?php

namespace Database\Factories;

use App\Enums\MailProvider;
use App\Models\Stack;
use App\Models\StackMailSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StackMailSetting>
 */
class StackMailSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stack_id' => Stack::factory(),
            'provider' => MailProvider::Smtp,
            'from_address' => 'routines@acme.example',
            'from_name' => 'Acme',
            'host' => 'smtp.example.com',
            'port' => 587,
            'scheme' => null,
            'username' => 'mailer@acme.example',
            'secret' => 'smtp-test-secret',
            'verified_at' => null,
        ];
    }

    /**
     * A stack configured with its own Resend API key.
     */
    public function resend(): static
    {
        return $this->state([
            'provider' => MailProvider::Resend,
            'host' => null,
            'port' => null,
            'scheme' => null,
            'username' => null,
            'secret' => 're_test_secret_key',
        ]);
    }

    /**
     * A stack whose mail settings have passed a test email send.
     */
    public function verified(): static
    {
        return $this->state([
            'verified_at' => now(),
        ]);
    }
}
