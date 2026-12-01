import { CalendarDays, X } from 'lucide-react';
import { useId } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useNow } from '@/hooks/use-now';
import {
    daysFromToday,
    formatShortDate,
    formatTaskDueDate,
    isDueDatePast,
} from '@/lib/dates';
import { cn } from '@/lib/utils';

export interface ITaskSheetDueDateChipProps {
    /** `YYYY-MM-DD`, or empty when the task has no due date. */
    dueDate: string;
    /** Done and closed tasks are never overdue. */
    isFinished: boolean;
    onDueDateChange(dueDate: string): void;
}

/** "Due today", "Due Fri", "Overdue since Nov 3"; "Due Nov 24" before hydration. */
function dueDateLabel(
    dueDate: string,
    isOverdue: boolean,
    now: Date | null,
): string {
    if (now === null) {
        return `Due ${formatShortDate(dueDate, null)}`;
    }

    const days = daysFromToday(dueDate, now);

    if (isOverdue && days < -1) {
        return `Overdue since ${formatShortDate(dueDate, now)}`;
    }

    const label = formatTaskDueDate(dueDate, now);

    return `Due ${Math.abs(days) <= 1 ? label.toLowerCase() : label}`;
}

/**
 * The due date as a chip, tinted red (and worded) when it has passed; it
 * opens a date field. The wording depends on the browser's clock, so the
 * server renders the plain date and the browser fills in the rest.
 */
export function TaskSheetDueDateChip({
    dueDate,
    isFinished,
    onDueDateChange,
}: ITaskSheetDueDateChipProps) {
    const now = useNow();
    const inputId = useId();
    const isOverdue =
        dueDate !== '' && !isFinished && isDueDatePast(dueDate, now);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                type="button"
                className={cn(
                    'inline-flex h-7 items-center gap-1.5 rounded-[7px] px-2.5 text-[13px] transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:h-11',
                    dueDate === ''
                        ? 'border border-dashed border-border text-muted-foreground hover:bg-muted hover:text-foreground'
                        : isOverdue
                          ? 'bg-destructive/10 font-semibold text-destructive hover:bg-destructive/15'
                          : 'border border-border font-semibold text-foreground/80 hover:bg-muted',
                )}
            >
                <CalendarDays className="size-[13px]" aria-hidden />
                {dueDate === '' ? (
                    'Add due date'
                ) : (
                    <time dateTime={dueDate} suppressHydrationWarning>
                        {dueDateLabel(dueDate, isOverdue, now)}
                    </time>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="z-[60] w-60">
                <DropdownMenuLabel className="text-xs font-semibold text-muted-foreground">
                    <label htmlFor={inputId}>Due date</label>
                </DropdownMenuLabel>
                <div className="px-2 pb-1.5">
                    <Input
                        id={inputId}
                        type="date"
                        autoFocus
                        value={dueDate}
                        onChange={(event) =>
                            onDueDateChange(event.target.value)
                        }
                        onKeyDown={(event) => {
                            // Keys type into the field instead of moving through the menu.
                            if (event.key !== 'Escape') {
                                event.stopPropagation();
                            }
                        }}
                        className="h-9"
                    />
                </div>
                {dueDate !== '' ? (
                    <DropdownMenuItem onSelect={() => onDueDateChange('')}>
                        <X aria-hidden />
                        Remove due date
                    </DropdownMenuItem>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
