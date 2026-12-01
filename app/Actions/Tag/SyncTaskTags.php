<?php

namespace App\Actions\Tag;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\Data\SyncTaskTagsData;
use App\Actions\Tag\Helpers\ResolveTagIds;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncTaskTags
{
    public function __construct(
        private readonly ResolveAccessibleContainer $containers,
        private readonly ResolveTagIds $resolveTagIds,
        private readonly TaskSecondaryPlacementHelper $payload,
        private readonly BroadcastStackChange $broadcast,
    ) {}

    public function handle(Task $task, SyncTaskTagsData $data, User $user): TaskData
    {
        $container = $this->containers->handle($user, $data->container_public_id, []);
        $isPlaced = (int) $task->container_id === (int) $container->id
            || $task->secondaryPlacements()->where('container_id', $container->id)->exists();

        if (! $isPlaced) {
            throw ValidationException::withMessages(['container_public_id' => ['This task is not in the selected container.']]);
        }

        $tagIds = $this->resolveTagIds->handle($container, $data->tag_public_ids);

        DB::transaction(function () use ($task, $container, $tagIds): void {
            $existing = $task->tags()
                ->where(fn ($query) => $query->whereNull('container_id')->orWhere('container_id', $container->id))
                ->pluck('tags.id');

            $task->tags()->detach($existing);
            $task->tags()->syncWithoutDetaching($tagIds);
        });

        $this->broadcast->forStackId($container->stack_id, 'task', $task->public_id);

        return $this->payload->taskData($task->fresh(), $user);
    }
}
