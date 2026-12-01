<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum StackRole: string
{
    case Admin = 'admin';
    case Member = 'member';
}
