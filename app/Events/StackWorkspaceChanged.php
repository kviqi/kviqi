<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class StackWorkspaceChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use InteractsWithSockets;

    public string $broadcastQueue = 'ai';

    /**
     * @param  array<string, string|null>  $relatedIds  public ids of what the subject belongs to, sent beside `public_id` (for example `task_public_id`)
     */
    public function __construct(
        public readonly string $stackPublicId,
        public readonly string $subject,
        public readonly ?string $publicId = null,
        public readonly array $relatedIds = [],
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('stacks.'.$this->stackPublicId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'WorkspaceChanged';
    }

    /**
     * @return array<string, string|null>
     */
    public function broadcastWith(): array
    {
        return [
            ...$this->relatedIds,
            'subject' => $this->subject,
            'public_id' => $this->publicId,
        ];
    }
}
