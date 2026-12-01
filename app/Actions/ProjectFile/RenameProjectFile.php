<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Data\RenameProjectFileData;
use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Models\ProjectFile;

class RenameProjectFile
{
    public function __construct(
        private readonly ProjectFileFormats $formats,
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Rename a file. Its versions keep their bytes; search shows the new name from its next read.
     * Callers check the person may update it.
     */
    public function handle(ProjectFile $file, RenameProjectFileData $data): ProjectFile
    {
        $file->update(['name' => $this->formats->cleanName($data->name)]);
        $this->broadcast->handle($file);

        return $file;
    }
}
