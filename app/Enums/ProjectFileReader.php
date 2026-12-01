<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How kviqi got a project file's text: as it is (text formats), from the XML inside an Office or
 * OpenDocument file, or from the stack's AI model (PDFs and images).
 */
#[TypeScript]
enum ProjectFileReader: string
{
    case Text = 'text';
    case Office = 'office';
    case Ai = 'ai';
}
