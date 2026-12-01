import { useHttp } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { tasks as searchTasks } from '@/routes/search';

type TSearchHitData = App.Actions.Search.Data.SearchHitData;

const DEBOUNCE_MS = 280;

/** How long a query has to be before it searches. */
export const MIN_TASK_QUERY_LENGTH = 3;

export interface IUseTaskSearchReturn {
    query: string;
    setQuery(value: string): void;
    tasks: TSearchHitData[];
    isLoading: boolean;
}

/**
 * Searches tasks by title as you type, only inside one container when its
 * public id is given. Older answers that arrive late are dropped.
 */
export function useTaskSearch(
    containerPublicId: string | null,
): IUseTaskSearchReturn {
    const { submit } = useHttp<Record<string, never>, TSearchHitData[]>({});
    const [query, setQuery] = useState('');
    const [tasks, setTasks] = useState<TSearchHitData[]>([]);
    const [isLoading, setIsLoading] = useState(false);
    const requestIdRef = useRef(0);

    useEffect(() => {
        const trimmed = query.trim();
        const requestId = ++requestIdRef.current;

        if (trimmed.length < MIN_TASK_QUERY_LENGTH) {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            setIsLoading(true);

            void (async () => {
                try {
                    const found = await submit(
                        searchTasks({
                            query: {
                                q: trimmed,
                                container: containerPublicId ?? undefined,
                            },
                        }),
                    );

                    if (requestId === requestIdRef.current) {
                        setTasks(found ?? []);
                    }
                } catch {
                    if (requestId === requestIdRef.current) {
                        setTasks([]);
                        toast.error('Could not search tasks');
                    }
                } finally {
                    if (requestId === requestIdRef.current) {
                        setIsLoading(false);
                    }
                }
            })();
        }, DEBOUNCE_MS);

        return () => window.clearTimeout(timeoutId);
    }, [query, containerPublicId, submit]);

    // A short query shows nothing, whatever an earlier search found.
    const isSearchable = query.trim().length >= MIN_TASK_QUERY_LENGTH;

    return {
        query,
        setQuery,
        tasks: isSearchable ? tasks : [],
        isLoading: isSearchable && isLoading,
    };
}
