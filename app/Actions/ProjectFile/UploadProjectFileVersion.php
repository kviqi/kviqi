<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Helpers\BroadcastProjectFileChange;
use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Actions\ProjectFile\Helpers\StoreProjectFileVersion;
use App\Models\ProjectFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadProjectFileVersion
{
    public function __construct(
        private readonly StoreProjectFileVersion $storeProjectFileVersion,
        private readonly ProjectFileFormats $formats,
        private readonly BroadcastProjectFileChange $broadcast,
    ) {}

    /**
     * Upload a new version of a file, from an upload or the bytes the personal MCP sends. kviqi
     * reads it again, so its summary and search follow the new version; the older versions stay,
     * to download. Callers check the person may update it, and the size.
     */
    public function handle(User $uploader, ProjectFile $file, UploadedFile|string $contents, ?string $mimeType = null): ProjectFile
    {
        $mimeType = $this->formats->mimeTypeFor($mimeType ?? ($contents instanceof UploadedFile ? $contents->getMimeType() : null), $file->name);

        DB::transaction(fn () => $this->storeProjectFileVersion->handle($file, $uploader, $contents, $mimeType));
        $this->broadcast->handle($file);

        return $file->refresh();
    }
}
