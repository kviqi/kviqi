import { Link } from '@inertiajs/react';
import { AgentRunStatusPill } from '@/components/agents/agent-run-status-pill';
import { RoutinePauseSwitch } from '@/components/routines/routine-pause-switch';
import { RoutineStatusPill } from '@/components/routines/routine-status-pill';
import { UserAvatar } from '@/components/user-avatar';
import { formatRoutineTime } from '@/lib/routines';
import { show as showRoutine } from '@/routes/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutineListRowProps {
    routine: TRoutineData;
    now: Date | null;
    /** Names the owner, for a list of everyone's routines. */
    showsOwner?: boolean;
}

/**
 * One routine: its name and agent, the schedule in words, the next run, the
 * last result and its on/off switch. The name opens its page.
 */
export function RoutineListRow({
    routine,
    now,
    showsOwner = false,
}: IRoutineListRowProps) {
    const isActive = routine.status === 'active';

    return (
        <li className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 rounded-[7px] px-2.5 py-2.5 text-[14.5px] transition-colors hover:bg-muted/60 md:grid-cols-[minmax(0,1fr)_180px_150px_96px_auto] md:py-2">
            <div className="min-w-0">
                <Link
                    href={showRoutine(routine.public_id)}
                    className="block truncate rounded-sm font-semibold hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {routine.name}
                </Link>
                <span className="mt-0.5 flex min-w-0 items-center gap-1.5 text-[13px] text-muted-foreground">
                    <UserAvatar
                        user={routine.agent}
                        className="size-4.5 shrink-0 rounded-[5px] text-[11px]"
                    />
                    <span className="truncate">
                        {routine.agent.name}
                        {showsOwner && routine.owner_name
                            ? ` · for ${routine.owner_name}`
                            : ''}
                    </span>
                </span>
            </div>
            <RoutinePauseSwitch
                routine={routine}
                className="col-start-2 row-span-2 row-start-1 md:col-start-5 md:row-span-1"
            />
            <span className="col-start-1 flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted-foreground md:contents">
                <span className="truncate md:text-[14px] md:text-foreground">
                    {routine.schedule_description}
                </span>
                <span className="before:content-['·_'] md:before:content-none">
                    {isActive && routine.next_run_at ? (
                        <time
                            dateTime={routine.next_run_at}
                            suppressHydrationWarning
                        >
                            Next: {formatRoutineTime(routine.next_run_at, now)}
                        </time>
                    ) : (
                        <RoutineStatusPill status={routine.status} />
                    )}
                </span>
                <span className="md:justify-self-start">
                    {routine.last_run_status ? (
                        <AgentRunStatusPill status={routine.last_run_status} />
                    ) : (
                        <span>Not run yet</span>
                    )}
                </span>
            </span>
        </li>
    );
}
