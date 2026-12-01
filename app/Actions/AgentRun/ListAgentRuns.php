<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Data\AgentRunSummaryData;
use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Task\Helpers\RestrictTasksToContainers;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ListAgentRuns
{
    public const int LIMIT = 20;

    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly VisibleContainerIds $visibleContainerIds,
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
    ) {}

    /**
     * The agent's latest runs the viewer may see (`AiRun::viewableBy()`), newest first. A run of
     * their own on a task they cannot see, such as one answering in a conversation, shows without
     * its task, since the task's title may say what it is about.
     *
     * @return Collection<int, AgentRunSummaryData>
     */
    public function handle(User $viewer, AiAgent $agent, int $limit = self::LIMIT): Collection
    {
        $containerIds = $this->visibleContainerIds->handle($viewer);

        return $this->viewable($viewer, AiRun::query()->where('agent_id', $agent->id), $containerIds)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->toBase()
            ->map(fn (AiRun $run): AgentRunSummaryData => $this->summary($run, $containerIds));
    }

    /**
     * Each agent's newest run still going that the viewer may see, by the same rules as
     * `handle()`, keyed by agent id. Agents with none are left out.
     *
     * @param  EloquentCollection<int, AiAgent>  $agents
     * @return Collection<int, AgentRunSummaryData>
     */
    public function latestActive(User $viewer, EloquentCollection $agents): Collection
    {
        if ($agents->isEmpty()) {
            return collect();
        }

        $containerIds = $this->visibleContainerIds->handle($viewer);

        return $this->viewable($viewer, AiRun::query()->whereIn('agent_id', $agents->modelKeys())->active(), $containerIds)
            ->latest('id')
            ->get()
            ->unique('agent_id')
            ->keyBy('agent_id')
            ->toBase()
            ->map(fn (AiRun $run): AgentRunSummaryData => $this->summary($run, $containerIds));
    }

    /**
     * The runs the viewer may open, with what `summary()` reads loaded.
     *
     * @param  Builder<AiRun>  $runs
     * @param  list<int>|null  $containerIds
     * @return Builder<AiRun>
     */
    private function viewable(User $viewer, Builder $runs, ?array $containerIds): Builder
    {
        return $runs
            ->viewableBy($viewer, $this->applyVisibleTasksScope->handle(Task::query(), $viewer))
            ->with(['task', ...$this->restrictTasksToContainers->eagerLoads($containerIds, 'task.')])
            ->withMin('attempts', 'started_at')
            ->withMax('attempts', 'finished_at');
    }

    /**
     * The run as the viewer sees it: without its task when they can't see the task's container.
     *
     * @param  list<int>|null  $containerIds
     */
    private function summary(AiRun $run, ?array $containerIds): AgentRunSummaryData
    {
        $container = $run->task === null ? null : $this->restrictTasksToContainers->container($run->task, $containerIds);

        if ($container === null) {
            $run->setRelation('task', null);
        }

        return AgentRunSummaryData::fromModel($run, $container);
    }
}
