<?php

namespace App\Actions\Todo\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A personal todo made from a conversation message: "Remind me later" sends only `remind_at`,
 * and "Add to todos with a note" may send all three.
 */
#[TypeScript]
class CreateTodoFromMessageData extends Data
{
    /**
     * @param  string|null  $title  defaults to the author and the start of the message
     * @param  string|null  $description  the note
     * @param  string|null  $remind_at  when to be reminded, in the future
     */
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly ?string $remind_at = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'remind_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
