<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum SearchHitType: string
{
    case Task = 'task';
    case Container = 'container';
    case Comment = 'comment';
    case Note = 'note';
    case Todo = 'todo';
}
