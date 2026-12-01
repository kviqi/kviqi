<?php

namespace App\Actions\StatusSet\Helpers;

use App\Models\Container;
use App\Models\Status;
use Illuminate\Validation\ValidationException;

class ResolveStatusByKey
{
    /**
     * @throws ValidationException
     */
    public function handle(Container $container, ?string $key, string $field = 'status_key'): ?Status
    {
        if ($key === null) {
            return null;
        }

        $container->loadMissing('statusSet.statuses');

        $status = $container->statusSet
            ->statuses
            ->firstWhere('key', $key);

        if ($status === null) {
            throw ValidationException::withMessages([
                $field => ['The provided status does not belong to this container\'s status set.'],
            ]);
        }

        return $status;
    }
}
