<?php

namespace Database\Factories;

use App\Models\Stack;
use App\Models\StackGitHubApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * @extends Factory<StackGitHubApp>
 */
class StackGitHubAppFactory extends Factory
{
    /**
     * Define the model's default state. The key is a real RSA key, so tokens can be signed with it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = 'kviqi-agent-'.fake()->unique()->numberBetween(1000, 999999);

        return [
            'stack_id' => Stack::factory(),
            'app_id' => fake()->unique()->numberBetween(100000, 9999999),
            'slug' => $slug,
            'name' => $slug,
            'owner_login' => 'acme',
            'private_key' => self::privateKey(),
            'bot_user_id' => fake()->numberBetween(100000, 9999999),
        ];
    }

    /**
     * One RSA key for every app a test makes, as making one is slow.
     */
    public static function privateKey(): string
    {
        static $key = null;

        if ($key === null) {
            $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

            if ($resource === false || ! openssl_pkey_export($resource, $key)) {
                throw new RuntimeException('OpenSSL could not make an RSA key for the test app.');
            }
        }

        return $key;
    }
}
