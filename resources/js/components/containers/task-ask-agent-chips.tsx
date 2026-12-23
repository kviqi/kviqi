import { Link } from '@inertiajs/react';
import { ListChecks, X } from 'lucide-react';
import type { ReactNode } from 'react';
import type { TStatusData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import { cn } from '@/lib/utils';
import { show as showTask } from '@/routes/tasks';

/** What a task's chip shows: its title and, when known, its status ring. */
export interface ITaskChip {
    public_id: string;
    title: string;
    /** Left out for a task found by search, which comes without its status. */
    status?: Pick<TStatusData, 'type' | 'color' | 'name'>;
}

const CHIP_CLASS =
    'inline-flex h-7 max-w-[220px] min-w-0 items-center gap-1.5 rounded-[7px] border border-border bg-muted/60 pr-2 pl-1.5 text-[12.5px] font-medium text-foreground pointer-coarse:h-9';

export interface ITaskAskAgentChipsProps {
    tasks: ITaskChip[];
    /** Takes a task off; without it the chips can't be removed. */
    onRemoveTask?(publicId: string): void;
    /** Each chip's title opens its task. */
    linkTasks?: boolean;
    /** Goes after the chips, such as "+ Add task". */
    trailing?: ReactNode;
    className?: string;
    chipClassName?: string;
}

/** A chip per task a chat is about: its status ring, title and ×. */
export function TaskAskAgentChips({
    tasks,
    onRemoveTask,
    linkTasks = false,
    trailing,
    className,
    chipClassName,
}: ITaskAskAgentChipsProps) {
    return (
        <ul
            aria-label="Tasks the chat is about"
            className={cn('flex flex-wrap gap-1.5', className)}
        >
            {tasks.map((task) => (
                <li
                    key={task.public_id}
                    className={cn(CHIP_CLASS, chipClassName)}
                >
                    {task.status ? (
                        <StatusRing
                            type={task.status.type}
                            color={task.status.color}
                            className="size-3.5"
                        />
                    ) : (
                        <ListChecks
                            aria-hidden
                            className="size-3.5 shrink-0 text-muted-foreground"
                        />
                    )}
                    {linkTasks ? (
                        <Link
                            href={showTask(task.public_id)}
                            className="truncate hover:underline"
                        >
                            {task.title}
                        </Link>
                    ) : (
                        <span className="truncate">{task.title}</span>
                    )}
                    {task.status ? (
                        <span className="sr-only">({task.status.name})</span>
                    ) : null}
                    {onRemoveTask ? (
                        <button
                            type="button"
                            aria-label={`Take ${task.title} off`}
                            title="Take off"
                            onClick={() => onRemoveTask(task.public_id)}
                            className="-mr-1 inline-flex size-5 shrink-0 items-center justify-center rounded-[5px] text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:size-8"
                        >
                            <X className="size-3.5" aria-hidden />
                        </button>
                    ) : null}
                </li>
            ))}
            {trailing ? (
                <li className="flex shrink-0 gap-1.5">{trailing}</li>
            ) : null}
        </ul>
    );
}
