import { CalendarClock } from 'lucide-react';
import { routineTemplateOutputLabel } from '@/lib/routines';

type TRoutineTemplateData = App.Actions.Routine.Data.RoutineTemplateData;

export interface IRoutineTemplateCardsProps {
    templates: TRoutineTemplateData[];
    /** Opens a new routine started from the template; unset while you can't make one. */
    onPick?(template: TRoutineTemplateData): void;
}

/** The templates as cards to start a routine from. */
export function RoutineTemplateCards({
    templates,
    onPick,
}: IRoutineTemplateCardsProps) {
    return (
        <ul
            aria-label="Templates"
            className="grid w-full gap-3 text-left sm:grid-cols-2"
        >
            {templates.map((template) => (
                <li key={template.key}>
                    <button
                        type="button"
                        onClick={() => onPick?.(template)}
                        disabled={!onPick}
                        className="flex h-full min-h-11 w-full flex-col gap-1 rounded-xl border border-border bg-card p-4 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-60"
                    >
                        <div className="flex w-full items-start justify-between gap-2">
                            <span className="text-[14.5px] font-semibold">
                                {template.name}
                            </span>
                            <span className="shrink-0 rounded-md bg-muted px-1.5 py-0.5 text-[11.5px] font-medium text-muted-foreground">
                                {routineTemplateOutputLabel(template)}
                            </span>
                        </div>
                        <span className="text-[13px] text-muted-foreground">
                            {template.description}
                        </span>
                        <span className="mt-auto inline-flex items-center gap-1.5 pt-1 text-[12.5px] text-muted-foreground">
                            <CalendarClock className="size-3.5" aria-hidden />
                            {template.schedule_description}
                        </span>
                    </button>
                </li>
            ))}
        </ul>
    );
}
