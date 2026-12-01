<?php

namespace App\Actions\Skill\Helpers;

use Illuminate\Validation\ValidationException;

class EnsureSkillNameAvailable
{
    /** Whether a skill in `place`, other than the one with id `ignoring`, has the name. */
    public function isTaken(SkillPlace $place, string $name, ?int $ignoring = null): bool
    {
        return $place->skills()
            ->where('name', $name)
            ->when($ignoring !== null, fn ($others) => $others->whereKeyNot($ignoring))
            ->exists();
    }

    /**
     * @throws ValidationException when the name is taken in `place`
     */
    public function handle(SkillPlace $place, string $name, ?int $ignoring = null): void
    {
        if ($this->isTaken($place, $name, $ignoring)) {
            throw ValidationException::withMessages([
                'name' => ["There's already a skill called {$name} here."],
            ]);
        }
    }
}
