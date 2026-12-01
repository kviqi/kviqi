<?php

namespace App\Actions\PersonalityPreset\Helpers;

use App\Models\PersonalityPreset;
use Illuminate\Validation\ValidationException;

class EnsurePersonalityPresetNameAvailable
{
    /**
     * @throws ValidationException when another preset in the workspace, other than `$ignoring`, has the name
     */
    public function handle(int $stackId, string $name, ?int $ignoring = null): void
    {
        $isTaken = PersonalityPreset::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId)
            ->where('name', $name)
            ->when($ignoring !== null, fn ($others) => $others->whereKeyNot($ignoring))
            ->exists();

        if ($isTaken) {
            throw ValidationException::withMessages(['name' => ["There's already a preset called {$name}."]]);
        }
    }
}
