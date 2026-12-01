import { X } from 'lucide-react';
import { SubtaskStatusMenu } from '@/components/containers/subtask-status-menu';
import { isFinishedStatus } from '@/components/containers/task-list-format';
import type { TStatusData } from '@/components/containers/types';
import { UserAvatar } from '@/components/user-avatar';
import type { TTaskSubtaskData } from '@/hooks/use-task-subtasks';
import { cn } from '@/lib/utils';

export interface ITaskSubtaskRowProps {
    subtask: TTaskSubtaskData;
    /** Null when the subtask lives in another container. */
    statuses: TStatusData[] | null;
    onStatusChanged(): void;
    onOpen?(subtask: TTaskSubtaskData): void;
    onRemove(subtask: TTaskSubtaskData): void;
}

export function TaskSubtaskRow({
    subtask,
    statuses,
    onStatusChanged,
    onOpen,
    onRemove,
}: ITaskSubtaskRowProps) {
    const isFinished = isFinishedStatus(subtask.status);
    const assignee = subtask.assignees[0] ?? null;

    return (
        <li className="group flex h-[38px] items-center gap-2.5 rounded-lg px-2 transition-colors hover:bg-muted/60">
            <SubtaskStatusMenu
                subtask={subtask}
                statuses={statuses}
                onStatusChanged={onStatusChanged}
            />
            <button
                type="button"
                onClick={() => onOpen?.(subtask)}
                disabled={!onOpen}
                className={cn(
                    'min-w-0 flex-1 truncate rounded-[5px] text-left text-[14.5px] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-default',
                    isFinished
                        ? 'text-muted-foreground line-through'
                        : 'text-foreground',
                )}
            >
                {subtask.title}
            </button>
            {assignee ? (
                <span title={assignee.name} className="flex shrink-0">
                    <UserAvatar
                        user={assignee}
                        variant="tile"
                        className="size-[22px] rounded-md text-[10.5px]"
                    />
                    <span className="sr-only">
                        , assigned to {assignee.name}
                    </span>
                </span>
            ) : null}
            <button
                type="button"
                onClick={() => onRemove(subtask)}
                aria-label={`Remove ${subtask.title}`}
                className="inline-flex size-7 shrink-0 items-center justify-center rounded-md text-muted-foreground reveal-on-hover transition-opacity hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <X className="size-3.5" aria-hidden />
            </button>
        </li>
    );
}
