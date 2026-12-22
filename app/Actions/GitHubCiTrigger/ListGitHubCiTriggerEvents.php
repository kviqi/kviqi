<?php

namespace App\Actions\GitHubCiTrigger;

use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerEventData;
use App\Models\GitHubCiTrigger;
use App\Models\GitHubCiTriggerEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class ListGitHubCiTriggerEvents
{
    public const int DEFAULT_LIMIT = 25;

    /**
     * Recent webhook deliveries handled by one CI trigger.
     *
     * @return Collection<int, GitHubCiTriggerEventData>
     */
    public function forTrigger(GitHubCiTrigger $trigger, int $limit = self::DEFAULT_LIMIT): Collection
    {
        return GitHubCiTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('trigger_id', $trigger->id)
            ->with(['trigger', 'repository', 'task', 'run'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (GitHubCiTriggerEvent $event): GitHubCiTriggerEventData => GitHubCiTriggerEventData::fromModel($event))
            ->values();
    }

    /**
     * Recent CI trigger deliveries across the actor's stack.
     *
     * @return Collection<int, GitHubCiTriggerEventData>
     */
    public function forStack(User $actor, int $limit = self::DEFAULT_LIMIT): Collection
    {
        return GitHubCiTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', (int) $actor->stack_id)
            ->with(['trigger', 'repository', 'task', 'run'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (GitHubCiTriggerEvent $event): GitHubCiTriggerEventData => GitHubCiTriggerEventData::fromModel($event))
            ->values();
    }
}
