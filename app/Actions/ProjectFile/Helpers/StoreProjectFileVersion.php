<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Enums\ProjectFileStatus;
use App\Jobs\ReadProjectFileJob;
use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class StoreProjectFileVersion
{
    /**
     * Keep the bytes as the file's next version, on the app's default disk, and read it once the
     * change is committed (`ReadProjectFileJob`). Earlier versions keep their bytes.
     *
     * @throws RuntimeException when the disk doesn't store the bytes. Laravel Cloud's disks and the
     *                          local disk report a failed write by returning false instead of
     *                          throwing, and a version must never point at bytes that aren't there.
     */
    public function handle(ProjectFile $file, User $uploader, UploadedFile|string $contents, string $mimeType): ProjectFileVersion
    {
        $disk = (string) config('filesystems.default');
        $number = (int) ProjectFileVersion::query()->where('file_id', $file->id)->max('number') + 1;
        $extension = Str::lower(Str::limit((string) pathinfo($file->name, PATHINFO_EXTENSION), 16, ''));
        $directory = "{$file->stack_id}/{$file->public_id}";
        $basename = $number.'-'.Str::random(12).($extension === '' ? '' : ".{$extension}");

        if ($contents instanceof UploadedFile) {
            $stored = Storage::disk($disk)->putFileAs($directory, $contents, $basename) !== false;
            $size = (int) $contents->getSize();
            $sha256 = (string) hash_file('sha256', $contents->getRealPath());
        } else {
            $stored = Storage::disk($disk)->put("{$directory}/{$basename}", $contents);
            $size = strlen($contents);
            $sha256 = hash('sha256', $contents);
        }

        if (! $stored) {
            throw new RuntimeException("The file {$file->public_id} couldn't be stored on the {$disk} disk.");
        }

        $version = ProjectFileVersion::query()->create([
            'file_id' => $file->id,
            'number' => $number,
            'disk' => $disk,
            'path' => "{$directory}/{$basename}",
            'mime_type' => $mimeType,
            'size' => $size,
            'sha256' => $sha256,
            'uploaded_by' => $uploader->id,
        ]);

        $file->update(['current_version_id' => $version->id, 'status' => ProjectFileStatus::Processing]);

        ReadProjectFileJob::dispatch($version->id)->afterCommit();

        return $version;
    }
}
