import { ChevronRight } from 'lucide-react';
import { StandupNoteItem } from '@/components/dashboard/standup-note-item';
import { formatStandupHeading } from '@/components/dashboard/standup-types';
import type { TStandupNote } from '@/components/dashboard/standup-types';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

export interface IStandupOlderNoteProps {
    note: TStandupNote;
}

/** An earlier standup, folded to its date and how many points it has. */
export function StandupOlderNote({ note }: IStandupOlderNoteProps) {
    const timestamp = note.ran_at ?? note.period_start;
    const summary =
        note.status === 'failed'
            ? 'failed'
            : `${note.pointers.length} ${note.pointers.length === 1 ? 'point' : 'points'}`;

    return (
        <Collapsible className="group/note">
            <CollapsibleTrigger className="flex min-h-11 items-center gap-1.5 rounded-sm text-[12.5px] text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-7">
                <ChevronRight
                    className="size-3 transition-transform group-data-[state=open]/note:rotate-90"
                    strokeWidth={2.4}
                    aria-hidden
                />
                <span suppressHydrationWarning>
                    {formatStandupHeading(timestamp)}
                </span>
                <span>· {summary}</span>
            </CollapsibleTrigger>
            <CollapsibleContent className="pt-1.5 pb-2">
                <StandupNoteItem note={note} />
            </CollapsibleContent>
        </Collapsible>
    );
}
