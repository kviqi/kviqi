<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where kviqi is with reading a project file: still reading it, read and searchable, a format it
 * can't read yet (still listed and downloadable), or reading went wrong.
 */
#[TypeScript]
enum ProjectFileStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Unreadable = 'unreadable';
    case Failed = 'failed';
}
