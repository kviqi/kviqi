import { CalendarClock, Plus } from 'lucide-react';
import { RoutineTemplateCards } from '@/components/routines/routine-template-cards';
import { Button } from '@/components/ui/button';

type TRoutineTemplateData = App.Actions.Routine.Data.RoutineTemplateData;

export interface IRoutinesEmptyStateProps {
    /** Set when you can make one: routines are on and you have an agent. */
    onCreate?(): void;
    /** Why you can't make one, when you can't. */
    blockedReason?: string | null;
    templates: TRoutineTemplateData[];
    /** Starts a new routine from a template; set when you can make one. */
    onPickTemplate?(template: TRoutineTemplateData): void;
}

/** The Routines page before you have any: what a routine is, and ways to make one, blank or from a template. */
export function RoutinesEmptyState({
    onCreate,
    blockedReason = null,
    templates,
    onPickTemplate,
}: IRoutinesEmptyStateProps) {
    return (
        <div className="flex flex-col items-center rounded-xl border border-border bg-muted/40 px-6 py-10 text-center">
            <span className="flex size-12 items-center justify-center rounded-xl bg-background text-muted-foreground">
                <CalendarClock
                    className="size-6"
                    strokeWidth={1.8}
                    aria-hidden
                />
            </span>
            <h2 className="mt-3 text-base font-bold">No routines yet</h2>
            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                A routine is a job an agent does by itself on a schedule, like
                “send me the project status every Friday at 8”. You say what to
                do, what it may change, and where the answer goes.
            </p>
            <Button
                type="button"
                onClick={onCreate}
                disabled={!onCreate}
                className="mt-4 h-11 md:h-9"
            >
                <Plus aria-hidden />
                New routine
            </Button>
            {blockedReason ? (
                <p className="mt-2 text-[13px] text-muted-foreground">
                    {blockedReason}
                </p>
            ) : null}
            {templates.length > 0 ? (
                <div className="mt-8 w-full max-w-3xl">
                    <h3 className="mb-3 text-[13px] font-semibold text-muted-foreground">
                        Or start from a template
                    </h3>
                    <RoutineTemplateCards
                        templates={templates}
                        onPick={onPickTemplate}
                    />
                </div>
            ) : null}
        </div>
    );
}
