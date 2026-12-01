<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a skill belongs, from the widest to the most specific. On a name clash an agent uses the
 * most specific one.
 */
#[TypeScript]
enum SkillLevel: string
{
    case Workspace = 'workspace';
    case Project = 'project';
    case Agent = 'agent';

    /** How specific it is: on a name clash, the higher one wins. */
    public function specificity(): int
    {
        return match ($this) {
            self::Workspace => 0,
            self::Project => 1,
            self::Agent => 2,
        };
    }
}
