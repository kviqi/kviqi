import { StandupNoteItem } from '@/components/dashboard/standup-note-item';
import { StandupOlderNote } from '@/components/dashboard/standup-older-note';
import { formatStandupHeading } from '@/components/dashboard/standup-types';
import type { TStandupNote } from '@/components/dashboard/standup-types';

export interface IStandupNoteListProps {
    notes: TStandupNote[];
}

/** The latest standup in full, and the earlier ones folded below it. */
export function StandupNoteList({ notes }: IStandupNoteListProps) {
    const [latest, ...older] = notes;

    if (!latest) {
        return (
            <p className="text-[13.5px] text-muted-foreground">
                No standups in the last few days. Run one to sum up your work
                since then.
            </p>
        );
    }

    return (
        <>
            <article>
                <p
                    suppressHydrationWarning
                    className="mb-1.5 text-xs font-semibold text-muted-foreground"
                >
                    {formatStandupHeading(latest.ran_at ?? latest.period_start)}
                </p>
                <StandupNoteItem note={latest} />
            </article>
            {older.length > 0 ? (
                <div className="mt-2.5 flex flex-col">
                    {older.map((note) => (
                        <StandupOlderNote key={note.public_id} note={note} />
                    ))}
                </div>
            ) : null}
        </>
    );
}
