import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { show as searchShow } from '@/routes/search';

export type TSearchResultsData = App.Actions.Search.Data.SearchResultsData;

const EMPTY_RESULTS: TSearchResultsData = {
    tasks: [],
    containers: [],
    comments: [],
    notes: [],
    todos: [],
};

const DEBOUNCE_MS = 280;
const MIN_QUERY_LENGTH = 3;

export interface IUseTopBarSearchReturn {
    query: string;
    results: TSearchResultsData;
    isLoading: boolean;
    isOpen: boolean;
    setQuery(value: string): void;
    open(): void;
    close(): void;
}

export function useTopBarSearch(): IUseTopBarSearchReturn {
    const { submit } = useHttp<Record<string, never>, TSearchResultsData>({});
    const [query, setQueryState] = useState('');
    const [results, setResults] = useState<TSearchResultsData>(EMPTY_RESULTS);
    const [isLoading, setIsLoading] = useState(false);
    const [isOpen, setIsOpen] = useState(false);
    const requestIdRef = useRef(0);

    const setQuery = useCallback((value: string): void => {
        setQueryState(value);
    }, []);

    const open = useCallback((): void => {
        setIsOpen(true);
    }, []);

    const close = useCallback((): void => {
        setIsOpen(false);
    }, []);

    useEffect(() => {
        const trimmed = query.trim();

        if (trimmed.length < MIN_QUERY_LENGTH) {
            requestIdRef.current += 1;
            setResults(EMPTY_RESULTS);
            setIsLoading(false);

            return;
        }

        const timeoutId = window.setTimeout(() => {
            const requestId = ++requestIdRef.current;
            setIsLoading(true);

            void (async () => {
                try {
                    const response = await submit(
                        searchShow({ query: { q: trimmed } }),
                    );

                    if (requestId !== requestIdRef.current) {
                        return;
                    }

                    setResults(response ?? EMPTY_RESULTS);
                } catch {
                    if (requestId !== requestIdRef.current) {
                        return;
                    }

                    setResults(EMPTY_RESULTS);
                    toast.error('Could not search');
                } finally {
                    if (requestId === requestIdRef.current) {
                        setIsLoading(false);
                    }
                }
            })();
        }, DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [query, submit]);

    return {
        query,
        results,
        isLoading,
        isOpen,
        setQuery,
        open,
        close,
    };
}
