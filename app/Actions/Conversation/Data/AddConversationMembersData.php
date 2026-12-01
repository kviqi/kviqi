<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * People in the stack to add to a chat or channel, by email. Each email is trimmed, and matched
 * whatever its case.
 */
#[TypeScript]
class AddConversationMembersData extends Data
{
    public const int MAX_PEOPLE = 50;

    /**
     * @param  list<string>  $emails
     */
    public function __construct(
        public readonly array $emails,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_array($properties['emails'] ?? null)) {
            $properties['emails'] = array_map(
                fn (mixed $email): mixed => is_string($email) ? trim($email) : $email,
                $properties['emails'],
            );
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'emails' => ['bail', 'required', 'array', 'min:1', 'max:'.self::MAX_PEOPLE],
            'emails.*' => ['bail', 'required', 'string', 'email', 'max:255'],
        ];
    }
}
