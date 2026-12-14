<?php

namespace App\Actions\Export\Helpers;

use App\Actions\Export\Data\ExportData;
use App\Enums\ExportStatus;
use App\Models\StackExport;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * An export's signed download link, which works until the export expires and only for the
 * person who started it, signed in.
 */
class ExportLinks
{
    public function url(StackExport $export, User $viewer): ?string
    {
        if ($export->status !== ExportStatus::Ready || $export->expires_at === null || $export->expires_at->isPast()) {
            return null;
        }

        if ((int) $export->user_id !== (int) $viewer->id) {
            return null;
        }

        return URL::temporarySignedRoute('exports.download', $export->expires_at, ['export' => $export->public_id]);
    }

    public function data(StackExport $export, User $viewer): ExportData
    {
        return ExportData::fromModel($export, $this->url($export, $viewer));
    }
}
