<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an export takes out: everything in the stack (admins only), or one person's own data.
 */
#[TypeScript]
enum ExportScope: string
{
    case Stack = 'stack';
    case Person = 'person';
}
