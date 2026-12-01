import { Check } from 'lucide-react';
import { useState } from 'react';
import { TaskStatusMenuRows } from '@/components/containers/task-status-menu-rows';
import { TaskTypeIcon } from '@/components/containers/task-type-icon';
import {
    TASK_TYPE_LABELS,
    TASK_TYPES,
} from '@/components/containers/task-type-options';
import type {
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type TTaskMenuSection = 'status' | 'type';

type TTaskType = TContainerTaskData['type'];

interface ITaskTypeStatusMenuContentProps {
    statuses: TStatusData[];
    statusKey: string;
    type: TTaskType;
    onStatusSelect(status: TStatusData): void;
    onTypeSelect(type: TTaskType): void;
}

/**
 * The status and type menu's content, opening on "Status". The menu unmounts
 * its content when it closes, so each opening starts on "Status" again.
 */
export function TaskTypeStatusMenuContent({
    statuses,
    statusKey,
    type,
    onStatusSelect,
    onTypeSelect,
}: ITaskTypeStatusMenuContentProps) {
    const [section, setSection] = useState<TTaskMenuSection>('status');

    return (
        <>
            <div
                className="grid grid-cols-2 gap-1 p-1"
                role="tablist"
                aria-label="Task menu"
            >
                <MenuTab
                    label="Status"
                    selected={section === 'status'}
                    onSelect={() => setSection('status')}
                />
                <MenuTab
                    label="Type"
                    selected={section === 'type'}
                    onSelect={() => setSection('type')}
                />
            </div>
            {section === 'status' ? (
                <TaskStatusMenuRows
                    statuses={statuses}
                    statusKey={statusKey}
                    onSelect={onStatusSelect}
                />
            ) : (
                TASK_TYPES.map((option) => (
                    <DropdownMenuItem
                        key={option}
                        onSelect={() => onTypeSelect(option)}
                    >
                        <TaskTypeIcon type={option} />
                        <span className="flex-1">
                            {TASK_TYPE_LABELS[option]}
                        </span>
                        {option === type ? (
                            <Check className="h-4 w-4 text-muted-foreground" />
                        ) : null}
                    </DropdownMenuItem>
                ))
            )}
        </>
    );
}

function MenuTab({
    label,
    selected,
    onSelect,
}: {
    label: string;
    selected: boolean;
    onSelect(): void;
}) {
    return (
        <button
            type="button"
            role="tab"
            aria-selected={selected}
            className={cn(
                'rounded-md px-2 py-1 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring',
                selected
                    ? 'bg-muted font-medium text-foreground'
                    : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
            )}
            onPointerDown={(event) => event.preventDefault()}
            onClick={onSelect}
        >
            {label}
        </button>
    );
}
