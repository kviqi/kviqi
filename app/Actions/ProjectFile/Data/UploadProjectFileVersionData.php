<?php

namespace App\Actions\ProjectFile\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/** A new version of a file, as a multipart upload; not exported to TypeScript or Rust. */
#[Hidden]
class UploadProjectFileVersionData extends Data
{
    public function __construct(
        public readonly UploadedFile $file,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return ['file' => UploadProjectFileData::fileRules()];
    }
}
