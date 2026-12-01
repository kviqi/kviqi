<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change to a routine, as its change log records it.
 */
#[TypeScript]
enum RoutineChangeKind: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Paused = 'paused';
    case Resumed = 'resumed';
    case Deleted = 'deleted';
    case RanNow = 'ran_now';
}
