<?php

namespace App\Actions\Shared\Helpers;

class EscapeMarkdown
{
    /**
     * Text from outside, made safe inside a Markdown message: on one line, with every Markdown
     * character escaped.
     */
    public static function text(string $text): string
    {
        $oneLine = trim((string) preg_replace('/\s+/u', ' ', $text));

        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~&])/', '\\\\$1', $oneLine);
    }
}
