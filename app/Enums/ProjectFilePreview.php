<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a project file can be previewed in kviqi: its text (Markdown rendered), or in the browser
 * from its inline link (PDFs and images). Other files are only downloaded.
 */
#[TypeScript]
enum ProjectFilePreview: string
{
    case Text = 'text';
    case Markdown = 'markdown';
    case Pdf = 'pdf';
    case Image = 'image';

    /**
     * Whether the browser shows it from its inline link, rather than kviqi from its text.
     */
    public function isInline(): bool
    {
        return $this === self::Pdf || $this === self::Image;
    }
}
