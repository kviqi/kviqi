import { FileText } from 'lucide-react';
import { PageCard } from '@/components/page-card';

type TSearchHitData = App.Actions.ProjectFile.Data.ProjectFileSearchHitData;

export interface IProjectFileSearchHitsProps {
    hits: TSearchHitData[];
    isSearching: boolean;
    /** Opens the file a passage is in. */
    onOpen(filePublicId: string): void;
}

/** "In the files": passages that match the search, each with where it sits in its file. */
export function ProjectFileSearchHits({
    hits,
    isSearching,
    onOpen,
}: IProjectFileSearchHitsProps) {
    return (
        <PageCard
            title="In the files"
            note={isSearching ? 'Searching…' : 'Passages that match'}
            className="px-2 pt-4 pb-2"
            headerClassName="px-2.5 pb-1.5"
        >
            {hits.length === 0 ? (
                <p className="px-2.5 py-3 text-sm text-muted-foreground">
                    {isSearching
                        ? 'Looking through what the files say…'
                        : 'Nothing in the files’ text matches.'}
                </p>
            ) : (
                <ul aria-label="Passages in the files">
                    {hits.map((hit) => (
                        <li key={`${hit.file_public_id}-${hit.chunk}`}>
                            <button
                                type="button"
                                onClick={() => onOpen(hit.file_public_id)}
                                className="flex min-h-11 w-full items-start gap-3 rounded-[7px] px-2.5 py-2.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <FileText
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                    aria-hidden
                                />
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-[14px] font-semibold">
                                        {hit.file_name}
                                    </span>
                                    <span className="block truncate text-[12.5px] text-muted-foreground">
                                        {hit.context}
                                    </span>
                                    <span className="mt-0.5 line-clamp-2 block text-[13.5px] text-foreground/85">
                                        {hit.snippet}
                                    </span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </PageCard>
    );
}
