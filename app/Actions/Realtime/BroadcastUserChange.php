<?php

namespace App\Actions\Realtime;

use App\Events\UserWorkspaceChanged;

class BroadcastUserChange
{
    public function handle(int $userId, string $subject, ?string $publicId = null): void
    {
        broadcast(new UserWorkspaceChanged(
            userId: $userId,
            subject: $subject,
            publicId: $publicId,
        ))->toOthers();
    }
}
