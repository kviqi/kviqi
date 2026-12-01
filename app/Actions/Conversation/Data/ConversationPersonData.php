<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A person in the stack, by email: to message directly, or to remove from a chat or channel. The
 * email is trimmed, and matched whatever its case.
 */
#[TypeScript]
class ConversationPersonData extends Data
{
    public function __construct(
        public readonly string $email,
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
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
        ];
    }
}
