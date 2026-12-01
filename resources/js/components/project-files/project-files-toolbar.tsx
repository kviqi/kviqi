import { DialogSearchInput } from '@/components/inbox/dialog-search-input';
import { SwitchTrack } from '@/components/ui/switch-track';

export interface IProjectFilesToolbarProps {
    query: string;
    onQueryChange(query: string): void;
    attachedOnly: boolean;
    onAttachedOnlyChange(attachedOnly: boolean): void;
}

/** Search the files by name and by what they say, and show only those on tasks. */
export function ProjectFilesToolbar({
    query,
    onQueryChange,
    attachedOnly,
    onAttachedOnlyChange,
}: IProjectFilesToolbarProps) {
    return (
        <div className="flex flex-wrap items-center gap-3">
            <div className="min-w-0 flex-1 basis-64">
                <DialogSearchInput
                    value={query}
                    onChange={onQueryChange}
                    label="Search files by name or what they say"
                    autoFocus={false}
                />
            </div>
            <button
                type="button"
                role="switch"
                aria-checked={attachedOnly}
                onClick={() => onAttachedOnlyChange(!attachedOnly)}
                className="flex min-h-11 items-center gap-2.5 rounded-[7px] px-2 text-sm text-foreground/80 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-9"
            >
                Only on tasks
                <SwitchTrack checked={attachedOnly} />
            </button>
        </div>
    );
}
