<?php

namespace App\Actions\Export\Data;

use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Models\StackExport;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One export as people see it. `download_url` is set only for a ready export, and only works
 * for the person who started it while they are signed in.
 */
#[TypeScript]
class ExportData extends Data
{
    /**
     * @param  array<string, int>|null  $counts
     */
    public function __construct(
        public readonly string $id,
        public readonly ExportScope $scope,
        public readonly ExportStatus $status,
        public readonly ?int $size,
        public readonly ?array $counts,
        public readonly ?string $error,
        public readonly string $started_by,
        public readonly string $created_at,
        public readonly ?string $finished_at,
        public readonly ?string $expires_at,
        public readonly ?string $download_url,
    ) {}

    public static function fromModel(StackExport $export, ?string $downloadUrl): self
    {
        return new self(
            id: $export->public_id,
            scope: $export->scope,
            status: $export->status,
            size: $export->size,
            counts: $export->counts,
            error: $export->error,
            started_by: (string) $export->user?->name,
            created_at: $export->created_at->toIso8601String(),
            finished_at: $export->finished_at?->toIso8601String(),
            expires_at: $export->expires_at?->toIso8601String(),
            download_url: $downloadUrl,
        );
    }
}
