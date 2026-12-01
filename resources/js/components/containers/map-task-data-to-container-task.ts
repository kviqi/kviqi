import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { hasSprintEnded } from '@/lib/dates';

type TTaskData = App.Actions.Task.Data.TaskData;

function containerToSummary(
    container: TContainerData,
): App.Actions.Container.Data.ContainerSummaryData {
    return {
        public_id: container.public_id,
        type: container.type,
        name: container.name,
        is_ended: hasSprintEnded(container, new Date()),
        is_hidden: false,
    };
}

export function mapTaskDataToContainerTaskData(
    task: TTaskData,
    container: TContainerData,
): TContainerTaskData {
    const isInViewedContainerAsMain =
        task.main_container.public_id === container.public_id;
    const viewedPlacement = isInViewedContainerAsMain
        ? undefined
        : task.secondary_placements.find(
              (placement) =>
                  placement.container.public_id === container.public_id,
          );
    const viewedContainer =
        isInViewedContainerAsMain || viewedPlacement
            ? containerToSummary(container)
            : task.main_container;

    return {
        public_id: task.public_id,
        is_main_container: viewedPlacement === undefined,
        type: task.type,
        title: task.title,
        description: task.description,
        due_date: task.due_date,
        time_estimate_minutes: task.time_estimate_minutes,
        sprint_points: task.sprint_points,
        priority: task.priority,
        roi: task.roi,
        sort_order: task.sort_order,
        main_container: task.main_container,
        main_status: task.main_status,
        viewed_container: viewedContainer,
        viewed_status: viewedPlacement?.status ?? task.main_status,
        team: task.team,
        assignees: task.assignees,
        is_agent_working: task.is_agent_working,
        stakeholders: task.stakeholders,
        tags: task.tags.filter(
            (tag) =>
                tag.scope === 'global' ||
                tag.container_public_id === container.public_id,
        ),
        secondary_placements: task.secondary_placements,
        is_subtask: task.is_subtask,
        parent: task.parent,
        comments_count: 0,
        subtasks_count: task.subtasks_count,
        created_at: task.created_at,
        updated_at: task.updated_at,
    };
}
