<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A part of a file that matches a search: the file, the part's number (`chunk`, to read from
 * with `read_project_file`), the heading it is under, its context line and a snippet of it.
 */
#[TypeScript]
class ProjectFileSearchHitData extends Data
{
    public function __construct(
        public readonly string $file_public_id,
        public readonly string $file_name,
        public readonly string $container_public_id,
        public readonly int $chunk,
        public readonly ?string $heading,
        public readonly string $context,
        public readonly string $snippet,
    ) {}
}
