<?php

namespace App\Actions\Export;

use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Models\StackExport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Streams an export's zip from its disk, so local volumes work too. The route's signature proves
 * the link is one kviqi handed out; this also requires the person who started it, so a forwarded
 * email doesn't leak the data.
 */
class DownloadExport
{
    /**
     * @throws AuthorizationException when someone else asks
     * @throws NotFoundHttpException when it isn't ready, has expired or is gone
     */
    public function handle(User $actor, string $publicId): StreamedResponse
    {
        $export = StackExport::query()->withoutGlobalScope('stack')->where('public_id', $publicId)->first();

        if ($export === null) {
            throw new NotFoundHttpException;
        }

        if ((int) $export->user_id !== (int) $actor->id) {
            throw new AuthorizationException('Only the person who started this export can download it.');
        }

        // Someone who left the stack, or an admin who was since demoted, loses the download too.
        if ((int) $export->stack_id !== (int) $actor->stack_id
            || ($export->scope === ExportScope::Stack && ! Gate::forUser($actor)->allows('export-stack'))) {
            throw new AuthorizationException('You can no longer download this export.');
        }

        if ($export->status !== ExportStatus::Ready || $export->disk === null || $export->path === null
            || $export->expires_at === null || $export->expires_at->isPast()
            || ! Storage::disk($export->disk)->exists($export->path)) {
            throw new NotFoundHttpException;
        }

        $name = 'kviqi-'.$export->scope->value.'-export-'.$export->created_at->format('Y-m-d').'.zip';

        return Storage::disk($export->disk)->download($export->path, $name, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
