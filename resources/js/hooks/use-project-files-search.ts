import { router, useHttp } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { index as containerFiles } from '@/routes/containers/files';
import { search as searchFiles } from '@/routes/files';

type TSearchHitData = App.Actions.ProjectFile.Data.ProjectFileSearchHitData;
type TListFilters = App.Actions.ProjectFile.Data.ListProjectFilesData;

const DEBOUNCE_MS = 300;

/** How long a query has to be before the files' text is searched. */
const MIN_CONTENT_QUERY_LENGTH = 2;

export interface IUseProjectFilesSearchReturn {
    query: string;
    setQuery(query: string): void;
    attachedOnly: boolean;
    setAttachedOnly(attachedOnly: boolean): void;
    /** Whether the query is long enough to search the files' text. */
    hasContentQuery: boolean;
    /** Passages in the files' text that match, while there is a query. */
    hits: TSearchHitData[];
    isSearching: boolean;
}

/**
 * The Files page's search: as you type, the list narrows to names that match
 * and the files' text is searched for passages; "attached to tasks" narrows
 * the list at once. Late answers to older queries are dropped.
 */
export function useProjectFilesSearch(
    containerPublicId: string,
    filters: TListFilters,
): IUseProjectFilesSearchReturn {
    const { submit } = useHttp<Record<string, never>, TSearchHitData[]>({});
    const [query, setQuery] = useState(filters.name ?? '');
    const [hits, setHits] = useState<TSearchHitData[]>([]);
    const [isSearching, setIsSearching] = useState(false);
    const requestId = useRef(0);
    const trimmed = query.trim();

    const visitList = (name: string, attachedOnly: boolean): void =>
        router.get(
            containerFiles.url(containerPublicId, {
                query: {
                    name: name === '' ? undefined : name,
                    attached_to_tasks: attachedOnly ? 1 : undefined,
                },
            }),
            {},
            {
                only: ['files', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    const visitListRef = useRef(visitList);

    useEffect(() => {
        visitListRef.current = visitList;
    });

    // The list: names that match, once typing pauses.
    useEffect(() => {
        if (trimmed === (filters.name ?? '')) {
            return;
        }

        const timeoutId = window.setTimeout(
            () => visitListRef.current(trimmed, filters.attached_to_tasks),
            DEBOUNCE_MS,
        );

        return () => window.clearTimeout(timeoutId);
    }, [filters.attached_to_tasks, filters.name, trimmed]);

    // The files' text: passages that match, once typing pauses.
    useEffect(() => {
        if (trimmed.length < MIN_CONTENT_QUERY_LENGTH) {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            const id = ++requestId.current;

            setIsSearching(true);
            submit(
                searchFiles({
                    query: {
                        query: trimmed,
                        container_public_id: containerPublicId,
                    },
                }),
            )
                .then((found) => {
                    if (id === requestId.current) {
                        setHits(found ?? []);
                    }
                })
                .catch(() => {
                    if (id === requestId.current) {
                        setHits([]);
                    }
                })
                .finally(() => {
                    if (id === requestId.current) {
                        setIsSearching(false);
                    }
                });
        }, DEBOUNCE_MS);

        return () => window.clearTimeout(timeoutId);
    }, [containerPublicId, submit, trimmed]);

    const hasContentQuery = trimmed.length >= MIN_CONTENT_QUERY_LENGTH;

    return {
        query,
        setQuery,
        attachedOnly: filters.attached_to_tasks,
        setAttachedOnly: (attachedOnly) => visitList(trimmed, attachedOnly),
        hasContentQuery,
        hits: hasContentQuery ? hits : [],
        isSearching: hasContentQuery && isSearching,
    };
}
