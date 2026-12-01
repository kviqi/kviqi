<?php

namespace App\Actions\Task\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\Tag\Data\TagData;
use App\Actions\Team\Data\TeamData;
use App\Actions\User\Data\UserData;
use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerTaskData extends Data
{
    /**
     * @param  DataCollection<int, TaskAssigneeData>  $assignees
     * @param  DataCollection<int, UserData>  $stakeholders
     * @param  DataCollection<int, TaskContainerPlacementData>  $secondary_placements
     * @param  DataCollection<int, TagData>  $tags
     */
    public function __construct(
        public readonly string $public_id,
        public readonly bool $is_main_container,
        public readonly TaskType $type,
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $due_date,
        public readonly ?int $time_estimate_minutes,
        public readonly ?int $sprint_points,
        public readonly ?TaskPriority $priority,
        public readonly ?TaskRoi $roi,
        public readonly int $sort_order,
        public readonly ContainerSummaryData $main_container,
        public readonly StatusData $main_status,
        public readonly ContainerSummaryData $viewed_container,
        public readonly StatusData $viewed_status,
        public readonly ?TeamData $team,
        #[DataCollectionOf(TaskAssigneeData::class)]
        public readonly DataCollection $assignees,
        public readonly bool $is_agent_working,
        #[DataCollectionOf(UserData::class)]
        public readonly DataCollection $stakeholders,
        #[DataCollectionOf(TaskContainerPlacementData::class)]
        public readonly DataCollection $secondary_placements,
        #[DataCollectionOf(TagData::class)]
        public readonly DataCollection $tags,
        public readonly bool $is_subtask,
        public readonly ?TaskSummaryData $parent,
        public readonly int $comments_count,
        public readonly int $subtasks_count,
        public readonly string $created_at,
        public readonly string $updated_at,
    ) {}

    /**
     * @param  list<int>|null  $visibleContainerIds  containers the viewer can see; null means all of them.
     *                                               A hidden main container keeps its id but not its name, and hidden placements are left out.
     */
    public static function fromViewedContainer(
        Task $task,
        Container $viewedContainer,
        Status $viewedStatus,
        bool $isMainContainer,
        int $sortOrder,
        ?array $visibleContainerIds = null,
    ): self {
        return new self(
            public_id: $task->public_id,
            is_main_container: $isMainContainer,
            type: $task->type,
            title: $task->title,
            description: $task->description,
            due_date: $task->due_date?->toDateString(),
            time_estimate_minutes: $task->time_estimate_minutes,
            sprint_points: $task->sprint_points,
            priority: $task->priority,
            roi: $task->roi,
            sort_order: $sortOrder,
            main_container: ContainerSummaryData::forViewer($task->container, $visibleContainerIds),
            main_status: StatusData::fromModel($task->status),
            viewed_container: ContainerSummaryData::fromModel($viewedContainer),
            viewed_status: StatusData::fromModel($viewedStatus),
            team: $task->team ? TeamData::fromModel($task->team) : null,
            assignees: TaskAssigneeData::collect($task->assignees, DataCollection::class),
            is_agent_working: $task->activeAgentRuns->isNotEmpty(),
            stakeholders: UserData::collect($task->stakeholders, DataCollection::class),
            secondary_placements: TaskContainerPlacementData::collect(
                TaskContainerPlacementData::visibleTo($task->secondaryPlacements, $visibleContainerIds),
                DataCollection::class,
            ),
            tags: TagData::collect(
                $task->tags->filter(fn ($tag): bool => $tag->container_id === null || $tag->container_id === $viewedContainer->id),
                DataCollection::class,
            ),
            is_subtask: $task->isSubtask(),
            parent: $task->relationLoaded('parent') && $task->parent !== null
                ? TaskSummaryData::fromModel($task->parent)
                : null,
            comments_count: (int) ($task->comments_count ?? $task->comments()->whereNull('deleted_at')->count()),
            subtasks_count: (int) ($task->subtasks_count ?? $task->subtasks()->count()),
            created_at: $task->created_at->toISOString(),
            updated_at: $task->updated_at->toISOString(),
        );
    }
}
