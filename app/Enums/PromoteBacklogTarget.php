<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum PromoteBacklogTarget: string
{
    case Current = 'current';
    case Upcoming = 'upcoming';
}
