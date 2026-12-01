import { Link } from '@inertiajs/react';
import { RoutineForm } from '@/components/routines/routine-form';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { useRoutineFormOptions } from '@/hooks/use-routine-form-options';
import { index as agentsIndex } from '@/routes/agents';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutineFormSheetProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The routine to change, or null to make one. */
    routine: TRoutineData | null;
    /** The agent a new routine starts with; the first one when null. */
    initialAgentPublicId?: string | null;
    /** The template a new routine starts from, if any. */
    initialTemplateKey?: string | null;
}

/**
 * The sheet that makes or changes a routine. What its form picks from loads
 * when it opens, with a skeleton meanwhile.
 */
export function RoutineFormSheet({
    open,
    onOpenChange,
    routine,
    initialAgentPublicId = null,
    initialTemplateKey = null,
}: IRoutineFormSheetProps) {
    const options = useRoutineFormOptions(open);

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="flex w-full flex-col gap-0 sm:max-w-xl"
            >
                <SheetHeader className="pr-12">
                    <SheetTitle className="text-lg font-bold">
                        {routine ? `Edit ${routine.name}` : 'New routine'}
                    </SheetTitle>
                    <SheetDescription>
                        A job an agent does by itself on a schedule, as you.
                    </SheetDescription>
                </SheetHeader>
                {!open ? null : options === null ? (
                    <RoutineFormSkeleton />
                ) : routine === null && options.agents.length === 0 ? (
                    <p className="px-4 text-sm text-muted-foreground">
                        A routine needs an agent to do it.{' '}
                        <Link
                            href={agentsIndex()}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Make an agent first
                        </Link>
                        .
                    </p>
                ) : (
                    <RoutineForm
                        routine={routine}
                        options={options}
                        starter={{
                            agentPublicId: initialAgentPublicId,
                            templateKey: initialTemplateKey,
                        }}
                        onClose={() => onOpenChange(false)}
                    />
                )}
            </SheetContent>
        </Sheet>
    );
}

function RoutineFormSkeleton() {
    return (
        <div aria-busy className="grid gap-5 px-4" aria-label="Loading">
            {[0, 1, 2, 3, 4].map((row) => (
                <div key={row} className="grid gap-2">
                    <Skeleton className="h-3.5 w-24" />
                    <Skeleton className="h-[38px] w-full" />
                </div>
            ))}
        </div>
    );
}
