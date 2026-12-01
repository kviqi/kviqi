<?php

namespace App\Actions\Skill\Data;

use App\Actions\Skill\Helpers\ReadSkillFile;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as someone writes it, in the Agent Skills format: its name, when to use it, the
 * instructions, and optional reference files beside them.
 */
#[TypeScript]
class SaveSkillData extends Data
{
    public const int MAX_INSTRUCTIONS_LENGTH = 50000;

    public const int MAX_FILES = 20;

    public const int MAX_FILE_LENGTH = 100000;

    /** Lowercase letters and digits, with single hyphens between them. */
    public const string NAME_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /** A relative path of plain folder and file names, which never leaves the skill's folder. */
    public const string FILE_PATH_PATTERN = '/^(?!\.)[A-Za-z0-9_.-]+(\/(?!\.)[A-Za-z0-9_.-]+)*$/';

    /**
     * @param  list<array{path: string, content: string|null}>  $files  an empty file's content may be null
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $instructions,
        public readonly array $files = [],
    ) {}

    /**
     * A skill from its `SKILL.md` and reference files, checked. A problem with the file itself is
     * reported under `$field`.
     *
     * @param  list<array{path: string, content: string|null}>  $files
     *
     * @throws ValidationException
     */
    public static function fromSkillFile(string $markdown, array $files = [], string $field = 'skill_md'): self
    {
        return self::validateAndCreate([...app(ReadSkillFile::class)->handle($markdown, $field), 'files' => $files]);
    }

    /**
     * What it sets on a skill: the text trimmed, and an empty file's content as an empty string.
     *
     * @return array{name: string, description: string, instructions: string, files: list<array{path: string, content: string}>}
     */
    public function skillAttributes(): array
    {
        return [
            'name' => $this->name,
            'description' => trim($this->description),
            'instructions' => trim($this->instructions),
            'files' => array_map(fn (array $file): array => ['path' => $file['path'], 'content' => $file['content'] ?? ''], $this->files),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:64', 'regex:'.self::NAME_PATTERN],
            'description' => ['required', 'string', 'max:1024'],
            'instructions' => ['required', 'string', 'max:'.self::MAX_INSTRUCTIONS_LENGTH],
            'files' => ['sometimes', 'array', 'max:'.self::MAX_FILES],
            'files.*.path' => ['bail', 'required', 'string', 'max:255', 'regex:'.self::FILE_PATH_PATTERN, 'not_in:SKILL.md', 'distinct'],
            'files.*.content' => ['present', 'nullable', 'string', 'max:'.self::MAX_FILE_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name.regex' => 'Use lowercase letters, digits and single hyphens, like release-notes.',
            'files.*.path.regex' => 'Use a relative path of plain names, like references/checklist.md.',
            'files.*.path.not_in' => 'The instructions are the skill\'s SKILL.md, so a file can\'t have that name.',
        ];
    }
}
