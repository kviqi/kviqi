<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file with its versions, newest first, and how many searchable parts (`chunk_count`)
 * kviqi read from it; `read_project_file` reads them by number.
 */
#[TypeScript]
class ProjectFileDetailData extends Data
{
    /**
     * @param  list<ProjectFileVersionData>  $versions
     */
    public function __construct(
        public readonly ProjectFileData $file,
        public readonly array $versions,
        public readonly int $chunk_count,
    ) {}
}
