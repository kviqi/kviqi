<?php

namespace App\Actions\Conversation\Data;

use App\Enums\ConversationVisibility;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A channel's name, description and visibility, for a new channel or all sent together to change
 * one. The name is trimmed and loses a leading `#` before it is validated, and is unique in the
 * stack among channels whatever its case. The description is trimmed, and a blank or null one is
 * none.
 */
#[TypeScript]
class ChannelData extends Data
{
    public const int MAX_NAME_LENGTH = 80;

    public const int MAX_DESCRIPTION_LENGTH = 250;

    public function __construct(
        public readonly string $name,
        public readonly ConversationVisibility $visibility,
        public readonly ?string $description = null,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['name'] ?? null)) {
            $properties['name'] = trim(ltrim(trim($properties['name']), '#'));
        }

        if (is_string($properties['description'] ?? null)) {
            $description = trim($properties['description']);
            $properties['description'] = $description === '' ? null : $description;
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:'.self::MAX_NAME_LENGTH],
            'visibility' => ['bail', 'required', 'string', Rule::enum(ConversationVisibility::class)],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
        ];
    }
}
