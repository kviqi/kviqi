<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('stacks.{stackPublicId}', function (User $user, string $stackPublicId): bool {
    if (! $user->hasStack()) {
        return false;
    }

    $user->loadMissing('stack');

    return $user->stack !== null
        && $user->stack->public_id === $stackPublicId;
});

Broadcast::channel('users.{userId}', function (User $user, int $userId): bool {
    return (int) $user->id === $userId;
});
