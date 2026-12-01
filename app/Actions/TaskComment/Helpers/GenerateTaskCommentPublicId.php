<?php

namespace App\Actions\TaskComment\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\TaskComment;

class GenerateTaskCommentPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a task comment.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: TaskComment::class,
            withTrashed: true,
        );
    }
}
