<?php

namespace App\Actions\ProjectFile\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * Not exported to TypeScript or Rust: it is a multipart upload, not JSON.
 *
 * A file to add to a project, or to a task (and optionally one of its comments).
 */
#[Hidden]
class UploadProjectFileData extends Data
{
    public function __construct(
        public readonly UploadedFile $file,
        /** A comment on the task it is added to. */
        public readonly ?string $comment_public_id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'file' => self::fileRules(),
            'comment_public_id' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * A file up to `files.max_size_mb`.
     *
     * @return list<string>
     */
    public static function fileRules(): array
    {
        return ['required', 'file', 'max:'.((int) config('files.max_size_mb') * 1024)];
    }
}
