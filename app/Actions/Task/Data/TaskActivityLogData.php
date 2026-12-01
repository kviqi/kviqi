<?php

namespace App\Actions\Task\Data;

use App\Actions\User\Data\UserData;
use App\Enums\TaskActivityEvent;
use App\Models\TaskActivityLog;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskActivityLogData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly TaskActivityEvent $event,
        public readonly ?UserData $user,
        public readonly ?UserData $on_behalf_of,
        public readonly ?string $from_status_key,
        public readonly ?string $from_status_name,
        public readonly ?string $from_status_type,
        public readonly ?string $to_status_key,
        public readonly ?string $to_status_name,
        public readonly ?string $to_status_type,
        public readonly ?string $from_container_public_id,
        public readonly ?string $to_container_public_id,
        public readonly string $created_at,
    ) {}

    public static function fromModel(TaskActivityLog $log): self
    {
        $log->loadMissing(['user', 'onBehalfOf', 'fromStatus', 'toStatus', 'fromContainer', 'toContainer']);

        return new self(
            id: $log->id,
            event: $log->event,
            user: $log->user ? UserData::fromModel($log->user) : null,
            on_behalf_of: $log->onBehalfOf ? UserData::fromModel($log->onBehalfOf) : null,
            from_status_key: $log->fromStatus?->key,
            from_status_name: $log->from_status_name,
            from_status_type: $log->from_status_type,
            to_status_key: $log->toStatus?->key,
            to_status_name: $log->to_status_name,
            to_status_type: $log->to_status_type,
            from_container_public_id: $log->fromContainer?->public_id,
            to_container_public_id: $log->toContainer?->public_id,
            created_at: $log->created_at?->toISOString() ?? now()->toISOString(),
        );
    }
}
