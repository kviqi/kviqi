<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who to message directly: another person in the stack, by email, or one of your own agents, by
 * its public id. Exactly one of the two is given. The email is trimmed, and matched whatever its case.
 */
#[TypeScript]
class DirectMessageData extends Data
{
    public function __construct(
        public readonly ?string $email = null,
        public readonly ?string $agent_public_id = null,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['email'] ?? null)) {
            $properties['email'] = trim($properties['email']);
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'email' => ['bail', 'nullable', 'required_without:agent_public_id', 'prohibits:agent_public_id', 'string', 'email', 'max:255'],
            'agent_public_id' => ['bail', 'nullable', 'required_without:email', 'string', 'max:32'],
        ];
    }
}
