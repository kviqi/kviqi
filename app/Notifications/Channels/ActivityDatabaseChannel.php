<?php

namespace App\Notifications\Channels;

use App\Notifications\ActivityNotification;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * Stores an activity line like the database channel does, and also whether an agent caused it, the
 * task it is about and the todo it came with, in their own columns so the For you page can list
 * people's and agents' lines apart, filter them by project, and show a line and its todo once.
 */
class ActivityDatabaseChannel extends DatabaseChannel
{
    /**
     * @return array<string, mixed>
     */
    protected function buildPayload($notifiable, Notification $notification): array
    {
        return [
            ...parent::buildPayload($notifiable, $notification),
            'from_agent' => $notification instanceof ActivityNotification && $notification->fromAgent,
            'task_id' => $notification instanceof ActivityNotification ? $notification->task?->id : null,
            'todo_id' => $notification instanceof ActivityNotification ? $notification->todoId : null,
        ];
    }
}
