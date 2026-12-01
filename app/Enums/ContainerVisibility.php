<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ContainerVisibility: string
{
    case Stack = 'stack';
    case Invited = 'invited';
}
