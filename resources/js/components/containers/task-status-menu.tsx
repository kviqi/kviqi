import { router } from '@inertiajs/react';
import { TASK_TYPE_LABELS } from '@/components/containers/task-type-options';
import { TaskTypeStatusMenuContent } from '@/components/containers/task-type-status-menu-content';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { taskListVisitOptions } from '@/lib/container-task-board-query';
import { change as changeSecondaryStatus } from '@/routes/tasks/secondary-containers/status';
import { change as changeMainStatus } from '@/routes/tasks/status';
import { change as changeType } from '@/routes/tasks/type';

type TTaskType = TContainerTaskData['type'];

interface ITaskStatusMenuProps {
    task: TContainerTaskData;
    container: TContainerData;
    statuses: TStatusData[];
}

/** The task's status ring, which opens a menu to change its status or type. */
export function TaskStatusMenu({
    task,
    container,
    statuses,
}: ITaskStatusMenuProps) {
    const status = task.viewed_status;

    const handleStatusChange = (nextStatus: TStatusData): void => {
        const endpoint = task.is_main_container
            ? changeMainStatus({ task: task.public_id })
            : changeSecondaryStatus({
                  task: task.public_id,
                  container: container.public_id,
              });

        router.visit(endpoint, {
            method: 'patch',
            data: { status_key: nextStatus.key },
            ...taskListVisitOptions({
                success: `Moved to ${nextStatus.name}`,
                error: 'Could not update task status',
            }),
        });
    };

    const handleTypeChange = (type: TTaskType): void => {
        if (type === task.type) {
            return;
        }

        router.patch(
            changeType.url({ task: task.public_id }),
            { type },
            taskListVisitOptions({
                success: `Type set to ${TASK_TYPE_LABELS[type]}`,
                error: 'Could not update task type',
            }),
        );
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="inline-flex size-7 shrink-0 items-center justify-center rounded-full transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                    aria-label={`${status.name}. Change status or type for ${task.title}`}
                    onClick={(event) => event.stopPropagation()}
                >
                    <StatusRing type={status.type} color={status.color} />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-56">
                <TaskTypeStatusMenuContent
                    statuses={statuses}
                    statusKey={status.key}
                    type={task.type}
                    onStatusSelect={handleStatusChange}
                    onTypeSelect={handleTypeChange}
                />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
