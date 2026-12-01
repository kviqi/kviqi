<?php

namespace App\Actions\Repository\Helpers;

use Illuminate\Validation\ValidationException;

class EnsureRepositoryNameAvailable
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
    ) {}

    /**
     * @throws ValidationException when the stack already has this repository
     */
    public function handle(int $stackId, string $name, ?int $ignoreRepositoryId = null): void
    {
        $existing = $this->findStackRepository->byName($stackId, $name);

        if ($existing !== null && $existing->id !== $ignoreRepositoryId) {
            throw ValidationException::withMessages([
                'name' => ['This repository has already been added.'],
            ]);
        }
    }
}
