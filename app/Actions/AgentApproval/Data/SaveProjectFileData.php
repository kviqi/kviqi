<?php

namespace App\Actions\AgentApproval\Data;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Markdown or text file an agent saves to a project (`save_project_file`): its name, which ends
 * in .md or .txt (.md is added to a name without an extension) and has no control or direction
 * characters, and its text, at most `MAX_CONTENT_BYTES`.
 */
#[TypeScript]
class SaveProjectFileData extends Data
{
    /** The most bytes of text an agent saves in one file. */
    public const int MAX_CONTENT_BYTES = 1024 * 1024;

    /** @var list<string> */
    private const array EXTENSIONS = ['md', 'txt'];

    public function __construct(
        public readonly string $name,
        public readonly string $content,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'content' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && strlen($value) > self::MAX_CONTENT_BYTES) {
                    $fail('A file you save may be at most 1 MB of text.');
                }
            }],
        ];
    }

    /**
     * Whether an agent may save a file of this name: Markdown or text.
     */
    public static function isSavableName(string $name): bool
    {
        return in_array(Str::lower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /**
     * The name it is saved under: with .md added when it has no extension.
     *
     * @throws ValidationException when it has another extension
     */
    public function fileName(): string
    {
        $name = trim($this->name);

        if (pathinfo($name, PATHINFO_EXTENSION) === '') {
            return $name.'.md';
        }

        return self::isSavableName($name)
            ? $name
            : throw ValidationException::withMessages(['name' => ['You can save Markdown (.md) and text (.txt) files only.']]);
    }
}
