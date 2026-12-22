import { router } from '@inertiajs/react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import type { ChangeEvent, KeyboardEvent } from 'react';
import { TopBarSearchField } from '@/components/search/top-bar-search-field';
import { TopBarSearchResults } from '@/components/search/top-bar-search-results';
import { useTopBarSearch } from '@/hooks/use-top-bar-search';
import { searchHitHref } from '@/lib/search-hit-href';

const MIN_QUERY_LENGTH = 3;

export interface ITopBarSearchProps {
    /** Focuses the field as it appears, as when it opens on phones. */
    autoFocus?: boolean;
    /** Escape was pressed, such as to close the phone search. */
    onDismiss?(): void;
}

export function TopBarSearch({
    autoFocus = false,
    onDismiss,
}: ITopBarSearchProps) {
    const inputId = useId();
    const listboxId = useId();
    const rootRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLInputElement>(null);
    const { query, results, isLoading, isOpen, setQuery, open, close } =
        useTopBarSearch();
    const [activeIndex, setActiveIndex] = useState(-1);

    const flatHits = useMemo(
        () => [
            ...results.tasks,
            ...results.containers,
            ...results.comments,
            ...results.notes,
            ...results.todos,
        ],
        [results],
    );

    const canShowPanel = isOpen && query.trim().length >= MIN_QUERY_LENGTH;
    const showEmpty = canShowPanel && !isLoading && flatHits.length === 0;

    const handleChange = (event: ChangeEvent<HTMLInputElement>): void => {
        setQuery(event.target.value);
        open();
    };

    const handleNavigate = (): void => {
        close();
        setQuery('');
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            inputRef.current?.blur();
            onDismiss?.();

            return;
        }

        if (!canShowPanel || flatHits.length === 0) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActiveIndex((current) =>
                current < flatHits.length - 1 ? current + 1 : 0,
            );

            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((current) =>
                current > 0 ? current - 1 : flatHits.length - 1,
            );

            return;
        }

        if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            const hit = flatHits[activeIndex];

            if (!hit) {
                return;
            }

            handleNavigate();
            router.visit(searchHitHref(hit));
        }
    };

    useEffect(() => {
        setActiveIndex(flatHits.length > 0 ? 0 : -1);
    }, [flatHits]);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const handlePointerDown = (event: MouseEvent): void => {
            if (!rootRef.current?.contains(event.target as Node)) {
                close();
            }
        };

        document.addEventListener('mousedown', handlePointerDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
        };
    }, [isOpen, close]);

    return (
        <div ref={rootRef} className="relative w-full min-w-0">
            <TopBarSearchField
                inputId={inputId}
                listboxId={listboxId}
                inputRef={inputRef}
                autoFocus={autoFocus}
                query={query}
                canShowPanel={canShowPanel}
                activeIndex={activeIndex}
                onChange={handleChange}
                onFocus={open}
                onKeyDown={handleKeyDown}
            />
            {canShowPanel ? (
                <TopBarSearchResults
                    id={listboxId}
                    results={results}
                    isLoading={isLoading}
                    showEmpty={showEmpty}
                    activeIndex={activeIndex}
                    onNavigate={handleNavigate}
                    onActiveIndexChange={setActiveIndex}
                />
            ) : null}
        </div>
    );
}
