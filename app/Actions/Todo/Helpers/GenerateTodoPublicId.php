<?php

namespace App\Actions\Todo\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\Todo;

class GenerateTodoPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a todo.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: Todo::class,
        );
    }
}
