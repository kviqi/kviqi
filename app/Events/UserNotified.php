<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Something for one person to see now, shown as a toast that opens `url` when clicked.
 * A new toast with the same `key` replaces the one before it.
 */
class UserNotified implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public string $broadcastQueue = 'ai';

    /**
     * @param  string  $url  a path in the app, such as `/inbox/AB12CD34EF`
     * @param  'message'|'mention'|'task'|'agent'  $icon
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $key,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly string $icon,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('users.'.$this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'Notified';
    }

    /**
     * @return array{key: string, title: string, body: string, url: string, icon: string}
     */
    public function broadcastWith(): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
