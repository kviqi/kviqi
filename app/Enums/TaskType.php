<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TaskType: string
{
    case Bug = 'bug';
    case Task = 'task';
    case Idea = 'idea';
    case Notes = 'notes';
}
