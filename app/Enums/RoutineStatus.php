<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a routine is: waiting for approval (a proposed one), running on its schedule, or paused.
 */
#[TypeScript]
enum RoutineStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Paused = 'paused';
}
