<?php

namespace App\Actions\ProjectFile\Data;

use App\Models\ProjectFileVersion;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One upload of a project file; `is_current` for the one kviqi read. */
#[TypeScript]
class ProjectFileVersionData extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly string $mime_type,
        public readonly int $size,
        public readonly ?string $uploaded_by_name,
        public readonly string $created_at,
        public readonly bool $is_current,
    ) {}

    /**
     * Expects `uploader` loaded.
     */
    public static function fromModel(ProjectFileVersion $version, ?int $currentVersionId): self
    {
        return new self(
            number: $version->number,
            mime_type: $version->mime_type,
            size: $version->size,
            uploaded_by_name: $version->uploader?->name,
            created_at: $version->created_at->toIso8601String(),
            is_current: $version->id === $currentVersionId,
        );
    }
}
