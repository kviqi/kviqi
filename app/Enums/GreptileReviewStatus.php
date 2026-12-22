<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where Greptile's newest review of a pull request stands. Greptile's three running steps
 * (`PENDING`, `REVIEWING_FILES`, `GENERATING_SUMMARY`) are one state here.
 */
#[TypeScript]
enum GreptileReviewStatus: string
{
    case Reviewing = 'reviewing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';

    /**
     * Map Greptile's own status, or null for one this version does not know.
     */
    public static function fromGreptile(mixed $status): ?self
    {
        return match ($status) {
            'PENDING', 'REVIEWING_FILES', 'GENERATING_SUMMARY' => self::Reviewing,
            'COMPLETED' => self::Completed,
            'FAILED' => self::Failed,
            'SKIPPED' => self::Skipped,
            default => null,
        };
    }
}
