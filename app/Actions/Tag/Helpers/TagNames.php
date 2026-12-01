<?php

namespace App\Actions\Tag\Helpers;

use Illuminate\Validation\ValidationException;

class TagNames
{
    /** @return array{name: string, normalized: string} */
    public function normalize(string $name): array
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            throw ValidationException::withMessages(['name' => ['The tag name cannot be blank.']]);
        }

        return ['name' => $trimmed, 'normalized' => mb_strtolower($trimmed)];
    }
}
