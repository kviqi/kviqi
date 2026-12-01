<?php

namespace App\Actions\Activity\Data;

use App\Enums\ActivityKind;
use Illuminate\Notifications\DatabaseNotification;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line in a person's activity list.
 */
#[TypeScript]
class ActivityData extends Data
{
    /**
     * @param  string  $body  Markdown, shown as one plain line
     * @param  string|null  $task_public_id  the task it is about; null on lines from before it was kept
     */
    public function __construct(
        public readonly string $id,
        public readonly ActivityKind $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $actor_name,
        public readonly bool $is_read,
        public readonly bool $is_archived,
        public readonly bool $from_agent,
        public readonly string $created_at,
        public readonly ?string $task_public_id = null,
    ) {}

    public static function fromModel(DatabaseNotification $notification): self
    {
        return new self(
            id: $notification->id,
            kind: ActivityKind::from($notification->data['kind']),
            title: $notification->data['title'],
            body: $notification->data['body'],
            actor_name: $notification->data['actor_name'] ?? null,
            is_read: $notification->read_at !== null,
            is_archived: $notification->archived_at !== null,
            from_agent: (bool) $notification->from_agent,
            created_at: $notification->created_at->toIso8601String(),
            task_public_id: $notification->data['task_public_id'] ?? null,
        );
    }
}
