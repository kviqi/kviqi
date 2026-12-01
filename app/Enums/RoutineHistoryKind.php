<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An entry in a routine's history: a run, or a time it came due and was skipped.
 */
#[TypeScript]
enum RoutineHistoryKind: string
{
    case Run = 'run';
    case Missed = 'missed';
}
