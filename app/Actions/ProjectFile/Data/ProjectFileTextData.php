<?php

namespace App\Actions\ProjectFile\Data;

use App\Enums\ProjectFileStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Some of a file's text: its parts `from_chunk` to `to_chunk` of `chunk_count`, and whether
 * there is more after them. A file kviqi couldn't read (`status`) has none.
 */
#[TypeScript]
class ProjectFileTextData extends Data
{
    /**
     * @param  list<ProjectFileChunkData>  $chunks
     */
    public function __construct(
        public readonly string $file_public_id,
        public readonly string $name,
        public readonly ProjectFileStatus $status,
        public readonly int $chunk_count,
        public readonly ?int $from_chunk,
        public readonly ?int $to_chunk,
        public readonly bool $has_more,
        public readonly array $chunks,
    ) {}
}
