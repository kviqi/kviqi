import { ChevronDown } from 'lucide-react';
import type { CSSProperties } from 'react';
import { TaskTypeIcon } from '@/components/containers/task-type-icon';
import { TASK_TYPE_LABELS } from '@/components/containers/task-type-options';
import { TaskTypeStatusMenuContent } from '@/components/containers/task-type-status-menu-content';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { StatusPill } from '@/components/status-sets/status-pill';
import { StatusRing } from '@/components/status-sets/status-ring';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type TTaskType = TContainerTaskData['type'];

export interface ITaskSheetStatusChipProps {
    status: TStatusData;
    statuses: TStatusData[];
    type: TTaskType;
    onStatusChange(statusKey: string): void;
    onTypeChange(type: TTaskType): void;
}

/**
 * The task's type and status as one tinted pill that opens the status and
 * type menu. Choices change the sheet's form; they are kept when it is saved.
 */
export function TaskSheetStatusChip({
    status,
    statuses,
    type,
    onStatusChange,
    onTypeChange,
}: ITaskSheetStatusChipProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                type="button"
                aria-label={`Type and status: ${TASK_TYPE_LABELS[type]}, ${status.name}. Change them`}
                className="relative inline-flex rounded-[7px] transition-opacity hover:opacity-85 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                style={
                    {
                        '--status': status.color ?? 'var(--muted-foreground)',
                    } as CSSProperties
                }
            >
                <StatusPill
                    name={status.name}
                    color={status.color}
                    type={status.type}
                    icon={
                        <>
                            <TaskTypeIcon
                                type={type}
                                className="size-3.5 text-current"
                            />
                            <span
                                aria-hidden
                                className="h-3.5 w-px bg-[color-mix(in_oklab,var(--status)_35%,transparent)]"
                            />
                            <StatusRing
                                type={status.type}
                                color={status.color}
                                className="size-3.5"
                            />
                        </>
                    }
                    className="h-7 rounded-[7px] pr-7 pl-2 uppercase pointer-coarse:h-11"
                />
                <ChevronDown
                    aria-hidden
                    strokeWidth={2.4}
                    className="pointer-events-none absolute top-1/2 right-2.5 size-3 -translate-y-1/2 text-[color-mix(in_oklab,var(--status)_62%,var(--foreground))]"
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="z-[60] w-56">
                <TaskTypeStatusMenuContent
                    statuses={statuses}
                    statusKey={status.key}
                    type={type}
                    onStatusSelect={(nextStatus) =>
                        onStatusChange(nextStatus.key)
                    }
                    onTypeSelect={onTypeChange}
                />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
