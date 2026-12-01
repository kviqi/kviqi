<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a routine's due time was skipped: its agent's machine was off, or its previous run was
 * still going, until it was too late to run.
 */
#[TypeScript]
enum RoutineMissReason: string
{
    case MachineOff = 'machine_off';
    case RunStillGoing = 'run_still_going';
}
