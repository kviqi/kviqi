<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Data\ProjectFileLinkData;
use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads never come from a public address, and a file never runs in kviqi's pages. A download
 * is always an attachment, and says it is its own type only when that type is safe
 * (`ProjectFileFormats::downloadType()`): HTML and SVG come as plain bytes. PDFs and images may
 * also be shown inline, from kviqi itself so they get `nosniff` and a sandbox.
 *
 * Through the app, a file in a bucket redirects to a short-lived signed address there, and one
 * kviqi keeps itself streams. The API and the MCP get a short-lived link instead
 * (`ProjectFileLinkData`): the bucket's signed address, or a signed link to kviqi's own download.
 */
class DownloadProjectFile
{
    public function __construct(
        private readonly ProjectFileFormats $formats,
    ) {}

    /**
     * The file's current version, or the one with this number, to whoever may see the file:
     * callers check. `$inline` shows a PDF or an image in the browser; anything else downloads.
     *
     * @throws ValidationException when there is no such version
     */
    public function response(ProjectFile $file, ?int $versionNumber = null, bool $inline = false): Response
    {
        $version = $this->version($file, $versionNumber);
        $inline = $inline && $this->formats->isInline($version->mime_type);
        $disk = Storage::disk($version->disk);

        if (! $inline && $this->isBucket($version)) {
            return redirect()->away($disk->temporaryUrl($version->path, $this->expiry(), $this->bucketHeaders($file, $version)));
        }

        return $disk->response($version->path, $file->name, [
            'Content-Type' => $this->formats->downloadType($version->mime_type),
            'Content-Disposition' => $this->disposition($inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT, $file->name),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A link to the file that works for `files.link_minutes`, without signing in.
     *
     * @throws ValidationException when there is no such version
     */
    public function link(ProjectFile $file, ?int $versionNumber = null): ProjectFileLinkData
    {
        $version = $this->version($file, $versionNumber);
        $expires = $this->expiry();

        $url = $this->isBucket($version)
            ? Storage::disk($version->disk)->temporaryUrl($version->path, $expires, $this->bucketHeaders($file, $version))
            : URL::temporarySignedRoute('files.download.signed', $expires, ['file' => $file->public_id, 'version' => $version->number]);

        return new ProjectFileLinkData(
            url: $url,
            expires_at: $expires->toIso8601String(),
            expires_in_minutes: (int) config('files.link_minutes'),
        );
    }

    /**
     * @throws ValidationException
     */
    public function version(ProjectFile $file, ?int $versionNumber): ProjectFileVersion
    {
        $version = $versionNumber === null
            ? ProjectFileVersion::query()->find($file->current_version_id)
            : ProjectFileVersion::query()->where('file_id', $file->id)->where('number', $versionNumber)->first();

        return $version ?? throw ValidationException::withMessages(['version' => ['The file has no such version.']]);
    }

    /**
     * What a bucket's signed address makes the download say: always an attachment, of a safe type.
     *
     * @return array{ResponseContentDisposition: string, ResponseContentType: string}
     */
    private function bucketHeaders(ProjectFile $file, ProjectFileVersion $version): array
    {
        return [
            'ResponseContentDisposition' => $this->disposition(HeaderUtils::DISPOSITION_ATTACHMENT, $file->name),
            'ResponseContentType' => $this->formats->downloadType($version->mime_type),
        ];
    }

    /**
     * A `Content-Disposition` with the name as it is (`filename*`), and an ASCII one beside it.
     */
    private function disposition(string $kind, string $name): string
    {
        $fallback = str_replace(['/', '\\', '%'], '-', Str::ascii($name)) ?: 'file';

        return HeaderUtils::makeDisposition($kind, $name, $fallback);
    }

    private function expiry(): CarbonInterface
    {
        return now()->addMinutes((int) config('files.link_minutes'));
    }

    private function isBucket(ProjectFileVersion $version): bool
    {
        return config("filesystems.disks.{$version->disk}.driver") === 's3';
    }
}
