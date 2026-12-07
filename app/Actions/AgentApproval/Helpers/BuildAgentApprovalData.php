<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\AgentApprovalKind;
use App\Models\AiApproval;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;

/**
 * Builds approvals as one viewer sees them. A `create_tasks` approval links to its container and
 * to the tasks it created, and an `update_tasks` one to the tasks it changes, only while the viewer
 * can see them, which takes two queries for any number of approvals: one for containers and one
 * for tasks.
 */
class BuildAgentApprovalData
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly DescribeAgentApproval $describeAgentApproval,
    ) {}

    /**
     * One approval as the viewer sees it.
     *
     * @param  Task|null  $visibleTask  the approval's task, only when the viewer may still see it
     */
    public function handle(AiApproval $approval, User $viewer, ?Task $visibleTask): AgentApprovalData
    {
        return $this->build($approval, $viewer, $visibleTask, $this->visibleLinks([$approval], $viewer));
    }

    /**
     * The containers, and created or changed tasks, of these approvals that the viewer can see,
     * keyed by container id and by task public id.
     *
     * @param  iterable<AiApproval>  $approvals
     * @return array{containers: array<int, Container>, tasks: array<string, Task>}
     */
    public function visibleLinks(iterable $approvals, User $viewer): array
    {
        $containerIds = [];
        $taskPublicIds = [];

        foreach ($approvals as $approval) {
            if ($approval->kind === AgentApprovalKind::UpdateTasks) {
                array_push($taskPublicIds, ...$approval->changedTaskPublicIds());

                continue;
            }

            if ($approval->kind !== AgentApprovalKind::CreateTasks) {
                continue;
            }

            if ($approval->containerId() !== null) {
                $containerIds[] = $approval->containerId();
            }

            array_push($taskPublicIds, ...$approval->createdTaskPublicIds());
        }

        $containers = $containerIds === [] ? [] : $this->applyVisibleContainersScope
            ->handle(Container::query()->whereIn('id', array_values(array_unique($containerIds))), $viewer)
            ->get(['id', 'public_id', 'name'])
            ->keyBy('id')
            ->all();

        $tasks = $taskPublicIds === [] ? [] : $this->applyVisibleTasksScope
            ->handle(Task::query()->whereIn('tasks.public_id', array_values(array_unique($taskPublicIds))), $viewer)
            ->get(['tasks.id', 'tasks.public_id', 'tasks.title'])
            ->keyBy('public_id')
            ->all();

        return ['containers' => $containers, 'tasks' => $tasks];
    }

    /**
     * @param  AiApproval  $approval  with its `requester` loaded, else it is loaded here
     * @param  Task|null  $visibleTask  the approval's task, only when the viewer may still see it
     * @param  array{containers: array<int, Container>, tasks: array<string, Task>}  $links  from `visibleLinks()`
     */
    public function build(AiApproval $approval, User $viewer, ?Task $visibleTask, array $links): AgentApprovalData
    {
        $containerId = $approval->containerId();

        return AgentApprovalData::fromModel(
            $approval,
            $visibleTask,
            $viewer->can('decide', $approval),
            $containerId !== null ? ($links['containers'][$containerId] ?? null) : null,
            array_values(array_filter(array_map(
                fn (string $publicId): ?Task => $links['tasks'][$publicId] ?? null,
                $approval->createdTaskPublicIds(),
            ))),
            $approval->kind->isPrivateToRequester() && (int) $approval->requested_by !== (int) $viewer->id
                ? 'Proposed '.$this->describeAgentApproval->inNeutralWords($approval)
                : null,
            $approval->kind === AgentApprovalKind::UpdateTasks ? $links['tasks'] : [],
        );
    }
}
