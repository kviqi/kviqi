<?php

namespace App\Actions\Container\Helpers;

use App\Models\Container;
use Illuminate\Validation\ValidationException;

class EnsureContainerAcceptsNewTasks
{
    /**
     * @throws ValidationException when the sprint container has ended
     */
    public function handle(Container $container): void
    {
        if ($container->hasEnded()) {
            throw ValidationException::withMessages([
                'container_public_id' => ['This sprint has ended. New tasks cannot be added.'],
            ]);
        }
    }
}
