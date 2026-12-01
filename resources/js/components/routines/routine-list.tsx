import { RoutineListRow } from '@/components/routines/routine-list-row';
import { useNow } from '@/hooks/use-now';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutineListProps {
    routines: TRoutineData[];
    /** Names each routine's owner, for a list of everyone's. */
    showsOwner?: boolean;
    'aria-label': string;
}

/** Routines in rows, with column names above them from `md` up. */
export function RoutineList({
    routines,
    showsOwner = false,
    'aria-label': ariaLabel,
}: IRoutineListProps) {
    const now = useNow();

    return (
        <div>
            <div
                aria-hidden
                className="hidden grid-cols-[minmax(0,1fr)_180px_150px_96px_44px] gap-x-3 px-2.5 pb-1.5 text-[12.5px] font-semibold text-muted-foreground md:grid"
            >
                <span>Routine</span>
                <span>Schedule</span>
                <span>Next run</span>
                <span>Last run</span>
                <span className="text-center">On</span>
            </div>
            <ul aria-label={ariaLabel}>
                {routines.map((routine) => (
                    <RoutineListRow
                        key={routine.public_id}
                        routine={routine}
                        now={now}
                        showsOwner={showsOwner}
                    />
                ))}
            </ul>
        </div>
    );
}
