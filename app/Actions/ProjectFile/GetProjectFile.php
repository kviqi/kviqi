<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Data\ProjectFileData;
use App\Actions\ProjectFile\Data\ProjectFileDetailData;
use App\Actions\ProjectFile\Data\ProjectFileVersionData;
use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use App\Models\User;

class GetProjectFile
{
    /**
     * A file with its versions, newest first. Callers check the person can see it.
     */
    public function handle(ProjectFile $file, User $viewer): ProjectFileDetailData
    {
        $file->loadMissing(ProjectFileData::relations());

        return new ProjectFileDetailData(
            file: ProjectFileData::fromModel($file, $viewer),
            versions: array_values(ProjectFileVersion::query()
                ->with('uploader')
                ->where('file_id', $file->id)
                ->orderByDesc('number')
                ->get()
                ->map(fn (ProjectFileVersion $version): ProjectFileVersionData => ProjectFileVersionData::fromModel($version, $file->current_version_id))
                ->all()),
            chunk_count: $file->chunk_count,
        );
    }

    /**
     * Just the file, after a change.
     */
    public function file(ProjectFile $file, User $viewer): ProjectFileData
    {
        return ProjectFileData::fromModel($file->loadMissing(ProjectFileData::relations()), $viewer);
    }
}
