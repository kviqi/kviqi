<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Models\Container;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveAccessibleContainer
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * @param  array<int, string>  $with
     *
     * @throws ValidationException when the container is not accessible to the user
     */
    public function handle(User $user, string $publicId, array $with = ['statusSet.statuses']): Container
    {
        $container = $this->applyVisibleContainersScope
            ->handle(Container::with($with)->where('public_id', $publicId), $user)
            ->first();

        if ($container === null) {
            throw ValidationException::withMessages([
                'container_public_id' => ['The selected container is invalid.'],
            ]);
        }

        return $container;
    }
}
