<?php

namespace App\Models\Concerns;

use App\Actions\Activity\Helpers\NotifyTaskDone;
use App\Actions\AgentLane\Helpers\StartLaneAgents;
use App\Actions\Task\Helpers\TaskActivityActor;
use App\Enums\StatusType;
use App\Enums\TaskActivityEvent;
use App\Models\Status;
use App\Models\TaskActivityLog;

/**
 * Hooks Eloquent created/updated/deleted events on the owning model and writes
 * task_activity_logs rows for: created, deleted, status_changed, container_moved.
 * A move into a done status from one that was not also tells the task's stakeholders, and a
 * move into any status starts the agents that listen on it.
 *
 * The trait assumes the model has: container_id, status_id, and belongs to a
 * container that in turn has a status set. It is designed for Task but avoids
 * hard-coded references where reasonably possible.
 */
trait LogsTaskActivity
{
    /**
     * Boot the trait by registering Eloquent event listeners.
     */
    public static function bootLogsTaskActivity(): void
    {
        static::created(function (self $model): void {
            /** @var Status|null $toStatus */
            $toStatus = $model->status_id ? Status::find($model->status_id) : null;

            TaskActivityLog::create([
                'task_id' => $model->getKey(),
                ...static::activityActorColumns(),
                'event' => TaskActivityEvent::Created->value,
                'to_container_id' => $model->container_id,
                'to_status_id' => $model->status_id,
                'to_status_name' => $toStatus?->name,
                'to_status_type' => static::resolveStatusTypeValue($toStatus?->type),
            ]);
        });

        static::updated(function (self $model): void {
            $statusChanged = $model->wasChanged('status_id');
            $containerMoved = $model->wasChanged('container_id');

            if ($statusChanged) {
                $fromStatusId = $model->getOriginal('status_id');
                $toStatusId = $model->status_id;

                /** @var Status|null $fromStatus */
                $fromStatus = $fromStatusId
                    ? Status::find($fromStatusId)
                    : null;

                /** @var Status|null $toStatus */
                $toStatus = $toStatusId ? Status::find($toStatusId) : null;

                TaskActivityLog::create([
                    'task_id' => $model->getKey(),
                    ...static::activityActorColumns(),
                    'event' => TaskActivityEvent::StatusChanged->value,
                    'from_status_id' => $fromStatusId,
                    'from_status_name' => $fromStatus?->name,
                    'from_status_type' => static::resolveStatusTypeValue($fromStatus?->type),
                    'to_status_id' => $toStatusId,
                    'to_status_name' => $toStatus?->name,
                    'to_status_type' => static::resolveStatusTypeValue($toStatus?->type),
                ]);

                if ($toStatus?->type === StatusType::Done && $fromStatus?->type !== StatusType::Done) {
                    app(NotifyTaskDone::class)->handle($model, app(TaskActivityActor::class)->actor());
                }

                if ($toStatus !== null) {
                    app(StartLaneAgents::class)->handle($model, $toStatus);
                }
            }

            if ($containerMoved) {
                TaskActivityLog::create([
                    'task_id' => $model->getKey(),
                    ...static::activityActorColumns(),
                    'event' => TaskActivityEvent::ContainerMoved->value,
                    'from_container_id' => $model->getOriginal('container_id'),
                    'to_container_id' => $model->container_id,
                ]);
            }
        });

        static::deleted(function (self $model): void {
            TaskActivityLog::create([
                'task_id' => $model->getKey(),
                ...static::activityActorColumns(),
                'event' => TaskActivityEvent::Deleted->value,
            ]);
        });
    }

    /**
     * Who made the change, and who they acted for when an agent made it.
     *
     * @return array{user_id: int|null, on_behalf_of_user_id: int|null}
     */
    protected static function activityActorColumns(): array
    {
        $actor = app(TaskActivityActor::class);

        return [
            'user_id' => $actor->actor()?->id,
            'on_behalf_of_user_id' => $actor->onBehalfOf()?->id,
        ];
    }

    /**
     * Resolve a status type value to a scalar string, handling both enum instances
     * and plain strings.
     *
     * @param  \BackedEnum|string|null  $type
     */
    protected static function resolveStatusTypeValue(mixed $type): ?string
    {
        if ($type === null) {
            return null;
        }

        if ($type instanceof \BackedEnum) {
            return (string) $type->value;
        }

        return (string) $type;
    }
}
