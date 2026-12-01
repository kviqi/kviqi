import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { index as todosIndex } from '@/routes/todos';

export type TTodoData = App.Actions.Todo.Data.TodoData;

export interface IUseTodosListReturn {
    todos: TTodoData[];
    isLoading: boolean;
    refetch(): Promise<void>;
}

export function useTodosList(enabled: boolean): IUseTodosListReturn {
    const { submit } = useHttp<Record<string, never>, TTodoData[]>({});
    const [todos, setTodos] = useState<TTodoData[]>([]);
    const [isLoading, setIsLoading] = useState(false);

    const refetch = useCallback(async (): Promise<void> => {
        setIsLoading(true);

        try {
            const response = await submit(todosIndex());

            setTodos(Array.isArray(response) ? response : []);
        } catch {
            setTodos([]);
            toast.error('Could not load todos');
        } finally {
            setIsLoading(false);
        }
    }, [submit]);

    useEffect(() => {
        if (!enabled) {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            void refetch();
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [enabled, refetch]);

    return {
        todos,
        isLoading,
        refetch,
    };
}
