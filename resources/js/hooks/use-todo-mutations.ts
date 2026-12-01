import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { reloadNextTodo } from '@/lib/reload-next-todo';
import { complete, reopen } from '@/routes/todos';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface IUseTodoMutationsOptions {
    onSuccess?(): void;
}

export interface IUseTodoMutationsReturn {
    busyId: string | null;
    /** Completes an open todo, or reopens a done one. */
    toggle(todo: TTodoData): void;
    handleMutated(): void;
}

export function useTodoMutations({
    onSuccess,
}: IUseTodoMutationsOptions = {}): IUseTodoMutationsReturn {
    const [busyId, setBusyId] = useState<string | null>(null);

    const handleMutated = (): void => {
        reloadNextTodo();
        onSuccess?.();
    };

    const toggle = (todo: TTodoData): void => {
        const isReopening = todo.is_completed;

        setBusyId(todo.public_id);
        router.post(
            (isReopening ? reopen : complete).url(todo.public_id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        isReopening ? 'Todo reopened' : 'Todo completed',
                    );
                    handleMutated();
                },
                onError: () =>
                    toast.error(
                        isReopening
                            ? 'Could not reopen todo'
                            : 'Could not complete todo',
                    ),
                onFinish: () => setBusyId(null),
            },
        );
    };

    return { busyId, toggle, handleMutated };
}
