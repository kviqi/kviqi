<?php

namespace App\Notifications\Channels;

use App\Actions\NotificationSettings\Helpers\QueueEmailNotification;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;

/**
 * Stores an activity line like the database channel does, and also whether an agent caused it, the
 * task it is about and the todo it came with, in their own columns so the For you page can list
 * people's and agents' lines apart, filter them by project, and show a line and its todo once.
 * When the recipient opted into email notifications for this kind, also queues it for batching or
 * their daily digest.
 */
class ActivityDatabaseChannel extends DatabaseChannel
{
    public function send($notifiable, Notification $notification): Model
    {
        $record = parent::send($notifiable, $notification);

        if ($notifiable instanceof User && $notification instanceof ActivityNotification && $record instanceof DatabaseNotification) {
            app(QueueEmailNotification::class)->forActivity($notifiable, $notification, (string) $record->id);
        }

        return $record;
    }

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
