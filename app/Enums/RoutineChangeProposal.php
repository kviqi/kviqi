<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change an agent may propose to one of the person's routines that uses it.
 */
#[TypeScript]
enum RoutineChangeProposal: string
{
    case Update = 'update';
    case Pause = 'pause';
    case Resume = 'resume';
    case Delete = 'delete';

    /**
     * The change as proposed ("pausing") or done ("paused").
     */
    public function verb(bool $done): string
    {
        return match ($this) {
            self::Update => $done ? 'changed' : 'changing',
            self::Pause => $done ? 'paused' : 'pausing',
            self::Resume => $done ? 'resumed' : 'resuming',
            self::Delete => $done ? 'deleted' : 'deleting',
        };
    }
}
