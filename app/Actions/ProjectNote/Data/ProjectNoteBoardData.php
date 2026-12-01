<?php

namespace App\Actions\ProjectNote\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A project's notice board: every pinned note, then the latest of the rest. */
#[TypeScript]
class ProjectNoteBoardData extends Data
{
    /**
     * @param  DataCollection<int, ProjectNoteData>  $pinned  newest pinned first
     * @param  DataCollection<int, ProjectNoteData>  $latest  newest first
     * @param  bool  $has_older  more notes are older than the latest shown
     */
    public function __construct(
        #[DataCollectionOf(ProjectNoteData::class)]
        public readonly DataCollection $pinned,
        #[DataCollectionOf(ProjectNoteData::class)]
        public readonly DataCollection $latest,
        public readonly bool $has_older,
    ) {}
}
