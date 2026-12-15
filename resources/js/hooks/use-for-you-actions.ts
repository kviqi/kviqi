import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { TForYouGroup, TTodoData } from '@/lib/for-you';
import { formatReminder } from '@/lib/message-reminders';
import { reloadNextTodo } from '@/lib/reload-next-todo';
import {
    archive,
    read,
    remind,
    restore,
    unread,
} from '@/routes/activity/group';
import { update as updateTodo } from '@/routes/todos';

const VISIT = { preserveScroll: true, preserveState: true } as const;

export interface IUseForYouActionsReturn {
    /** Moves a row to Done, with Undo. */
    markDone(group: TForYouGroup): void;
    /** Puts a row from Done back in the inbox. */
    restoreGroup(group: TForYouGroup): void;
    toggleRead(group: TForYouGroup): void;
    /** Puts a row off until `at`, with Undo, or brings it back now with null. */
    remindGroup(group: TForYouGroup, at: Date | null): void;
    /** Puts a todo off until `at`, or brings it back now with null. */
    remindTodo(todo: TTodoData, at: Date | null): void;
}

/** What a For you row's buttons do: done, read or new, and remind me later. */
export function useForYouActions(): IUseForYouActionsReturn {
    const restoreGroup = (group: TForYouGroup): void =>
        router.delete(restore.url(group.key), {
            ...VISIT,
            onSuccess: () => reloadNextTodo(),
            onError: () => toast.error('Could not bring it back'),
        });

    const remindGroup = (group: TForYouGroup, at: Date | null): void =>
        router.post(
            remind.url(group.key),
            { remind_at: at?.toISOString() ?? null },
            {
                ...VISIT,
                onSuccess: () => {
                    if (at === null) {
                        toast.success('Back in your inbox');

                        return;
                    }

                    toast.success(
                        `Moved to Later until ${formatReminder(at)}`,
                        {
                            action: {
                                label: 'Undo',
                                onClick: () => remindGroup(group, null),
                            },
                        },
                    );
                },
                onError: () => toast.error('Could not set the reminder'),
            },
        );

    return {
        markDone: (group) =>
            router.post(
                archive.url(group.key),
                {},
                {
                    ...VISIT,
                    onSuccess: () => {
                        reloadNextTodo();
                        toast.success('Marked done', {
                            action: {
                                label: 'Undo',
                                onClick: () => restoreGroup(group),
                            },
                        });
                    },
                    onError: () => toast.error('Could not mark it done'),
                },
            ),
        restoreGroup,
        toggleRead: (group) =>
            group.unread_count > 0
                ? router.post(read.url(group.key), {}, VISIT)
                : router.delete(unread.url(group.key), VISIT),
        remindGroup,
        remindTodo: (todo, at) =>
            router.put(
                updateTodo.url(todo.public_id),
                {
                    title: todo.title,
                    description: todo.description,
                    deadline: todo.deadline,
                    todo_date: todo.todo_date,
                    remind_at: at?.toISOString() ?? null,
                    task_public_id: todo.task?.public_id ?? null,
                },
                {
                    ...VISIT,
                    onSuccess: () => {
                        reloadNextTodo();
                        toast.success(
                            at
                                ? `Moved to Later until ${formatReminder(at)}`
                                : 'Back in your todos',
                        );
                    },
                    onError: () => toast.error('Could not set the reminder'),
                },
            ),
    };
}
