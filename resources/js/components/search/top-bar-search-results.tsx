import { TopBarSearchResultItem } from '@/components/search/top-bar-search-result-item';
import { Spinner } from '@/components/ui/spinner';
import type { TSearchResultsData } from '@/hooks/use-top-bar-search';
import type { TSearchHitData } from '@/lib/search-hit-href';

export interface ISearchResultSection {
    key: keyof TSearchResultsData;
    label: string;
    hits: TSearchHitData[];
}

export interface ITopBarSearchResultsProps {
    id: string;
    results: TSearchResultsData;
    isLoading: boolean;
    showEmpty: boolean;
    activeIndex: number;
    onNavigate(): void;
    onActiveIndexChange(index: number): void;
}

export function TopBarSearchResults({
    id,
    results,
    isLoading,
    showEmpty,
    activeIndex,
    onNavigate,
    onActiveIndexChange,
}: ITopBarSearchResultsProps) {
    const sections: ISearchResultSection[] = (
        [
            { key: 'tasks', label: 'Tasks', hits: results.tasks },
            {
                key: 'containers',
                label: 'Containers',
                hits: results.containers,
            },
            { key: 'comments', label: 'Comments', hits: results.comments },
            { key: 'notes', label: 'Notes', hits: results.notes },
            { key: 'todos', label: 'Todos', hits: results.todos },
        ] satisfies ISearchResultSection[]
    ).filter((section) => section.hits.length > 0);

    let runningIndex = -1;

    return (
        <div
            id={id}
            role="listbox"
            aria-label="Search results"
            className="absolute top-full z-50 mt-1 max-h-80 w-full overflow-y-auto rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md"
        >
            {isLoading ? (
                <div className="flex items-center gap-2 px-2 py-1.5 text-xs text-muted-foreground">
                    <Spinner className="size-3" aria-hidden />
                    <span>Searching…</span>
                </div>
            ) : null}

            {!isLoading && showEmpty ? (
                <p className="px-3 py-4 text-center text-sm text-muted-foreground">
                    No results
                </p>
            ) : null}

            {sections.map((section) => (
                <div key={section.key} className="py-1">
                    <p className="px-2 py-1.5 text-xs font-medium text-muted-foreground">
                        {section.label}
                    </p>
                    <ul
                        role="group"
                        aria-label={section.label}
                        className="flex flex-col"
                    >
                        {section.hits.map((hit) => {
                            runningIndex += 1;
                            const index = runningIndex;

                            return (
                                <TopBarSearchResultItem
                                    key={`${hit.type}-${hit.public_id}`}
                                    hit={hit}
                                    id={`${id}-option-${index}`}
                                    isActive={activeIndex === index}
                                    onNavigate={onNavigate}
                                    onHover={() => onActiveIndexChange(index)}
                                />
                            );
                        })}
                    </ul>
                </div>
            ))}
        </div>
    );
}
