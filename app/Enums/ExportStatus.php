<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How building an export goes: queued, being built, ready to download, or failed.
 */
#[TypeScript]
enum ExportStatus: string
{
    case Queued = 'queued';
    case Building = 'building';
    case Ready = 'ready';
    case Failed = 'failed';

    /**
     * Still on its way: a second export of the same kind waits for it.
     */
    public function isRunning(): bool
    {
        return $this === self::Queued || $this === self::Building;
    }
}
