import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import { toast } from 'sonner';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import {
    getTaskListGridStyle,
    TASK_LIST_GRID_CLASS_NAME,
} from '@/components/containers/task-list-grid';
import type { TContainerTaskData } from '@/components/containers/types';
import { normalizeContainerTasks } from '@/lib/container-task-board-query';
import { cn } from '@/lib/utils';
import { store as storeTask } from '@/routes/tasks';

interface IInlineCreateTaskProps {
    containerPublicId: string;
    statusKey: string;
    existingTaskIds: string[];
    onCreated(task: TContainerTaskData): void;
    onCancel(): void;
    variant: 'list' | 'board';
    visibleColumns?: TTaskListColumnKey[];
}

export function InlineCreateTask({
    containerPublicId,
    statusKey,
    existingTaskIds,
    onCreated,
    onCancel,
    variant,
    visibleColumns = [],
}: IInlineCreateTaskProps) {
    const [title, setTitle] = useState('');
    const [isSaving, setIsSaving] = useState(false);

    const save = (): void => {
        const trimmed = title.trim();

        if (trimmed === '' || isSaving) {
            return;
        }

        const knownIds = new Set(existingTaskIds);
        setIsSaving(true);

        router.post(
            storeTask.url(),
            {
                container_public_id: containerPublicId,
                type: 'task',
                title: trimmed,
                status_key: statusKey,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['tasks', 'status_summaries', 'container'],
                onSuccess: (page) => {
                    const created = normalizeContainerTasks(
                        page.props.tasks as
                            | TContainerTaskData[]
                            | { data: TContainerTaskData[] },
                    ).find(
                        (task) =>
                            !knownIds.has(task.public_id) &&
                            task.title === trimmed,
                    );

                    if (!created) {
                        toast.error('Could not open the new task');
                        onCancel();

                        return;
                    }

                    onCreated(created);
                },
                onError: (errors) => {
                    const message = errors.title ?? 'Could not add task';
                    toast.error(Array.isArray(message) ? message[0] : message);
                    setIsSaving(false);
                },
            },
        );
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
        if (event.key === 'Enter') {
            event.preventDefault();
            save();
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            onCancel();
        }
    };

    const input = (
        <input
            value={title}
            autoFocus
            disabled={isSaving}
            placeholder="Task name"
            aria-label="Task name"
            className="h-8 min-w-0 flex-1 bg-transparent text-[14.5px] font-medium text-foreground outline-none placeholder:text-muted-foreground disabled:opacity-50"
            onChange={(event) => setTitle(event.target.value)}
            onKeyDown={handleKeyDown}
            onBlur={() => {
                if (!isSaving && title.trim() === '') {
                    onCancel();
                }
            }}
        />
    );

    if (variant === 'board') {
        return (
            <li className="rounded-[10px] border border-ring bg-card px-3 py-1.5 ring-[3px] ring-ring/30">
                {input}
            </li>
        );
    }

    return (
        <li
            className={cn(
                TASK_LIST_GRID_CLASS_NAME,
                'h-11 rounded-lg bg-muted/40 ring-1 ring-ring/40 ring-inset',
            )}
            style={getTaskListGridStyle(visibleColumns)}
        >
            <span />
            <span className="flex justify-center text-muted-foreground">
                <Plus aria-hidden className="size-4" />
            </span>
            <div className="col-[3/-1] flex min-w-0 items-center">{input}</div>
        </li>
    );
}
