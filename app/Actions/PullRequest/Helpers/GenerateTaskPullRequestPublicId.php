<?php

namespace App\Actions\PullRequest\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\TaskPullRequest;

class GenerateTaskPullRequestPublicId
{
    public const int LENGTH = 10;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * Generate a unique 10-character public id for a pull request on a task.
     */
    public function handle(): string
    {
        return $this->generatePublicId->unique(
            length: self::LENGTH,
            modelClass: TaskPullRequest::class,
        );
    }
}
