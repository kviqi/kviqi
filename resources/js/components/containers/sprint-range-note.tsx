import { Info } from 'lucide-react';
import { parseDateOnly } from '@/lib/dates';

const DATE_FORMAT: Intl.DateTimeFormatOptions = {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
};

export interface ISprintRangeNoteProps {
    /** `YYYY-MM-DD`, or empty while none is set. */
    startDate: string;
    lengthDays: number;
    sprintName: string;
}

/** "Sprint 1 runs from Mon 23 Nov to Sun 6 Dec", from the fields above it. */
export function SprintRangeNote({
    startDate,
    lengthDays,
    sprintName,
}: ISprintRangeNoteProps) {
    if (startDate === '' || !Number.isInteger(lengthDays) || lengthDays < 1) {
        return null;
    }

    const start = parseDateOnly(startDate);

    if (Number.isNaN(start.getTime())) {
        return null;
    }

    const end = new Date(start);
    end.setDate(start.getDate() + lengthDays - 1);

    return (
        <p
            role="status"
            className="flex gap-2 rounded-lg bg-primary/5 px-3 py-2.5 text-[13px] leading-normal text-foreground/80"
        >
            <Info className="mt-px size-4 shrink-0 text-primary" aria-hidden />
            {sprintName} runs from{' '}
            {start.toLocaleDateString(undefined, DATE_FORMAT)} to{' '}
            {end.toLocaleDateString(undefined, DATE_FORMAT)}.
        </p>
    );
}
