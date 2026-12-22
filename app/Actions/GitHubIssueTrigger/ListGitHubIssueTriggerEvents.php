<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerEventData;
use App\Models\GitHubIssueTrigger;
use App\Models\GitHubIssueTriggerEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class ListGitHubIssueTriggerEvents
{
    public const int DEFAULT_LIMIT = 25;

    /**
     * Recent delivery log entries for one trigger.
     *
     * @return Collection<int, GitHubIssueTriggerEventData>
     */
    public function forTrigger(GitHubIssueTrigger $trigger, int $limit = self::DEFAULT_LIMIT): Collection
    {
        return GitHubIssueTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('trigger_id', $trigger->id)
            ->with(['trigger', 'repository', 'task', 'run'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (GitHubIssueTriggerEvent $event): GitHubIssueTriggerEventData => GitHubIssueTriggerEventData::fromModel($event))
            ->values();
    }

    /**
     * Recent delivery log entries across the actor's stack.
     *
     * @return Collection<int, GitHubIssueTriggerEventData>
     */
    public function forStack(User $actor, int $limit = self::DEFAULT_LIMIT): Collection
    {
        return GitHubIssueTriggerEvent::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', (int) $actor->stack_id)
            ->with(['trigger', 'repository', 'task', 'run'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (GitHubIssueTriggerEvent $event): GitHubIssueTriggerEventData => GitHubIssueTriggerEventData::fromModel($event))
            ->values();
    }
}
