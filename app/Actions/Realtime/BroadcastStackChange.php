<?php

namespace App\Actions\Realtime;

use App\Events\StackWorkspaceChanged;
use App\Models\Stack;
use App\Models\User;

class BroadcastStackChange
{
    /**
     * @param  array<string, string|null>  $relatedIds  public ids of what the subject belongs to, sent beside `public_id`
     */
    public function handle(string $stackPublicId, string $subject, ?string $publicId = null, array $relatedIds = []): void
    {
        broadcast(new StackWorkspaceChanged(
            stackPublicId: $stackPublicId,
            subject: $subject,
            publicId: $publicId,
            relatedIds: $relatedIds,
        ))->toOthers();
    }

    /**
     * @param  array<string, string|null>  $relatedIds  public ids of what the subject belongs to, sent beside `public_id`
     */
    public function forUser(User $user, string $subject, ?string $publicId = null, array $relatedIds = []): void
    {
        if (! $user->hasStack()) {
            return;
        }

        $user->loadMissing('stack');

        if ($user->stack === null) {
            return;
        }

        $this->handle($user->stack->public_id, $subject, $publicId, $relatedIds);
    }

    /**
     * @param  array<string, string|null>  $relatedIds  public ids of what the subject belongs to, sent beside `public_id`
     */
    public function forStackId(int $stackId, string $subject, ?string $publicId = null, array $relatedIds = []): void
    {
        $stackPublicId = $this->stackPublicId($stackId);

        if ($stackPublicId !== null) {
            $this->handle($stackPublicId, $subject, $publicId, $relatedIds);
        }
    }

    /**
     * The stack's public id, which names its channel, or null when the stack is gone. A caller
     * sending several changes looks it up once and passes it to `handle()`.
     */
    public function stackPublicId(int $stackId): ?string
    {
        $stackPublicId = Stack::query()->whereKey($stackId)->value('public_id');

        return is_string($stackPublicId) && $stackPublicId !== '' ? $stackPublicId : null;
    }
}
