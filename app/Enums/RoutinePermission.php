<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a run may do with a write tool, or a routine's run about one kind of action: not at all
 * (the run doesn't get the tool), propose it as an approval card for the person the run works
 * for, or do it straight away.
 */
#[TypeScript]
enum RoutinePermission: string
{
    case Off = 'off';
    case AskFirst = 'ask_first';
    case DoIt = 'do_it';

    /**
     * How it reads on screens and approval cards.
     */
    public function label(): string
    {
        return match ($this) {
            self::Off => 'Off',
            self::AskFirst => 'Ask first',
            self::DoIt => 'Do it',
        };
    }
}
