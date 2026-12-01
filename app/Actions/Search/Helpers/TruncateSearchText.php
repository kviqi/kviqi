<?php

namespace App\Actions\Search\Helpers;

use Illuminate\Support\Str;

class TruncateSearchText
{
    /**
     * Truncate search titles/snippets for the command palette (~80–120 chars).
     */
    public function handle(?string $text, int $limit = 100): ?string
    {
        if ($text === null) {
            return null;
        }

        $trimmed = trim($text);

        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, $limit);
    }
}
