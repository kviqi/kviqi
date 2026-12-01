<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ContainerView: string
{
    case List = 'list';
    case Board = 'board';
}
