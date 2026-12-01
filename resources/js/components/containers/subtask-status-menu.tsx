import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { TaskStatusMenuRows } from '@/components/containers/task-status-menu-rows';
import type { TStatusData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useContainerStatuses } from '@/hooks/use-container-statuses';
import type { TTaskSubtaskData } from '@/hooks/use-task-subtasks';
import { change as changeTaskStatus } from '@/routes/tasks/status';

export interface ISubtaskStatusMenuProps {
    subtask: TTaskSubtaskData;
    /** Null when the subtask's main container isn't the viewed one; its statuses load when the menu opens. */
    statuses: TStatusData[] | null;
    onStatusChanged?(): void;
}

export function SubtaskStatusMenu({
    subtask,
    statuses,
    onStatusChanged,
}: ISubtaskStatusMenuProps) {
    const [open, setOpen] = useState(false);
    const mainContainerStatuses = useContainerStatuses(
        open && statuses === null && !subtask.main_container.is_hidden
            ? subtask.main_container.public_id
            : null,
    );
    const statusOptions = statuses ??
        mainContainerStatuses ?? [subtask.main_status];

    const handleStatusChange = (status: TStatusData): void => {
        if (status.key === subtask.status.key) {
            return;
        }

        router.patch(
            changeTaskStatus.url({ task: subtask.public_id }),
            { status_key: status.key },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    onStatusChanged?.();
                },
                onError: () => toast.error('Could not update subtask status'),
            },
        );
    };

    return (
        <DropdownMenu open={open} onOpenChange={setOpen}>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="inline-flex size-6 shrink-0 items-center justify-center rounded-md transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label={`Change status for ${subtask.title}. Current status: ${subtask.status.name}`}
                    onClick={(event) => event.stopPropagation()}
                >
                    <StatusRing
                        type={subtask.status.type}
                        color={subtask.status.color}
                        className="size-[17px]"
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="z-[60] w-52">
                <TaskStatusMenuRows
                    statuses={statusOptions}
                    statusKey={subtask.status.key}
                    onSelect={handleStatusChange}
                />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
