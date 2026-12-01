<?php

namespace App\Notifications;

use App\Enums\ActivityKind;
use App\Models\Task;
use App\Notifications\Channels\ActivityDatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * One line in a person's activity list. Stored only: it is never mailed.
 */
class ActivityNotification extends Notification
{
    /**
     * @param  bool  $fromAgent  whether an agent caused it, which lists it with the agents' lines
     * @param  Task|null  $task  the task it is about
     * @param  int|null  $todoId  the todo it came with, which the For you page shows it as
     */
    public function __construct(
        public readonly ActivityKind $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly ?string $actorName,
        public readonly bool $fromAgent = false,
        public readonly ?Task $task = null,
        public readonly ?int $todoId = null,
    ) {}

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        return [ActivityDatabaseChannel::class];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: string, actor_name: string|null, task_public_id: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind->value,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'actor_name' => $this->actorName,
            'task_public_id' => $this->task?->public_id,
        ];
    }
}
