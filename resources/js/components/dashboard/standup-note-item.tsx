import type { TStandupNote } from '@/components/dashboard/standup-types';

export interface IStandupNoteItemProps {
    note: TStandupNote;
}

/** One standup's points: a bold line and a quiet detail each. */
export function StandupNoteItem({ note }: IStandupNoteItemProps) {
    if (note.status === 'failed') {
        return (
            <p className="text-[13.5px] text-destructive">
                {note.error_message ?? 'This standup could not be made.'}
            </p>
        );
    }

    return (
        <ul className="flex list-disc flex-col gap-2 pl-4 text-[13.5px] leading-snug">
            {note.pointers.map((pointer, index) => (
                <li key={`${note.public_id}-${index}`}>
                    <strong className="font-semibold">{pointer.title}</strong>
                    {pointer.detail ? (
                        <span className="text-muted-foreground">
                            {' '}
                            {pointer.detail}
                        </span>
                    ) : null}
                </li>
            ))}
        </ul>
    );
}
