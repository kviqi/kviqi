<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class UserWorkspaceChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use InteractsWithSockets;

    public string $broadcastQueue = 'ai';

    public function __construct(
        public readonly int $userId,
        public readonly string $subject,
        public readonly ?string $publicId = null,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('users.'.$this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'WorkspaceChanged';
    }

    /**
     * @return array{subject: string, public_id: string|null}
     */
    public function broadcastWith(): array
    {
        return [
            'subject' => $this->subject,
            'public_id' => $this->publicId,
        ];
    }
}
