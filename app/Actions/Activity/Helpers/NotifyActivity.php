<?php

namespace App\Actions\Activity\Helpers;

use App\Actions\Realtime\BroadcastUserChange;
use App\Enums\ActivityKind;
use App\Events\UserNotified;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Tells people about something on a task: a line in their activity list, and a toast that
 * opens the task. Only people who can see the task are told, never agents or tools, and never
 * the person who did it. So a guest, or someone taken off a project, who is still an assignee,
 * a watcher or in a comment thread hears nothing about a task they can no longer open.
 */
class NotifyActivity
{
    /** The longest body shown, as one plain line. */
    private const int BODY_LENGTH = 140;

    public const string SUBJECT = 'activity';

    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * @param  iterable<User>  $recipients
     * @param  int|null  $todoId  the todo the one recipient was given with it, so the two show as one
     */
    public function handle(iterable $recipients, ?User $actor, ActivityKind $kind, Task $task, string $title, ?string $body = null, ?int $todoId = null): void
    {
        $task->loadMissing('container.users');
        $people = Collection::make($recipients)
            ->unique('id')
            ->filter(fn (User $user): bool => $user->isPerson() && $user->hasStack() && ! $user->is($actor) && $user->can('view', $task))
            ->values();

        if ($people->isEmpty()) {
            return;
        }

        $body = Str::limit($body ?? $task->title, self::BODY_LENGTH);
        $url = route('tasks.show', $task->public_id, absolute: false);

        Notification::send($people, new ActivityNotification(
            $kind,
            $title,
            $body,
            $url,
            $actor?->name,
            fromAgent: $actor?->isAgent() ?? false,
            task: $task,
            todoId: $todoId,
        ));

        foreach ($people as $person) {
            broadcast(new UserNotified(
                userId: $person->id,
                key: 'task-'.$task->public_id,
                title: $title,
                body: $body,
                url: $url,
                icon: $kind->toastIcon(),
            ));
            $this->broadcastUserChange->handle($person->id, self::SUBJECT);
        }
    }
}
