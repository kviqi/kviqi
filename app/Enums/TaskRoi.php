<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TaskRoi: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
