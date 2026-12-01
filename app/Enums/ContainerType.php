<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ContainerType: string
{
    case Sprint = 'sprint';
    case Project = 'project';
    case List = 'list';
}
