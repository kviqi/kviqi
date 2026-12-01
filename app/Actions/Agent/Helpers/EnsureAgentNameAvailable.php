<?php

namespace App\Actions\Agent\Helpers;

use App\Models\AiAgent;
use Illuminate\Validation\ValidationException;

class EnsureAgentNameAvailable
{
    /**
     * @throws ValidationException when another agent in the stack already uses the name
     */
    public function handle(int $stackId, string $name, ?int $ignoreAgentId = null): void
    {
        $isTaken = AiAgent::query()
            ->where('stack_id', $stackId)
            ->where('name', $name)
            ->when($ignoreAgentId !== null, fn ($query) => $query->whereKeyNot($ignoreAgentId))
            ->exists();

        if ($isTaken) {
            throw ValidationException::withMessages([
                'name' => ['An agent with this name already exists.'],
            ]);
        }
    }
}
