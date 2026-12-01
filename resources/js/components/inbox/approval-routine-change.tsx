import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarClock } from 'lucide-react';
import { RoutineEmailsAnyoneWarning } from '@/components/routines/routine-emails-anyone-warning';
import { RoutinePermissionPill } from '@/components/routines/routine-permission-pill';
import { ROUTINE_CHANGE_PROPOSALS } from '@/lib/routines';
import { show as showRoutine } from '@/routes/routines';

type TProposedRoutineChangeData =
    App.Actions.AgentApproval.Data.ProposedRoutineChangeData;

export interface IApprovalRoutineChangeProps {
    change: TProposedRoutineChangeData;
}

/**
 * A change an agent proposes to one of your routines: what changes from → to
 * (with anything turning to Do it marked), or pause, resume or delete.
 */
export function ApprovalRoutineChange({ change }: IApprovalRoutineChangeProps) {
    const { verb, description } = ROUTINE_CHANGE_PROPOSALS[change.kind];

    return (
        <div className="space-y-2">
            <Link
                href={showRoutine(change.routine_public_id)}
                className="inline-flex max-w-full items-center gap-1.5 rounded-md text-xs font-medium text-primary underline-offset-2 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <CalendarClock className="size-3.5 shrink-0" aria-hidden />
                <span className="truncate">Routine: {change.routine_name}</span>
            </Link>
            {change.kind === 'update' ? (
                <ul aria-label="Changes" className="grid gap-1.5 text-sm">
                    {change.changes.map((line) => (
                        <li key={line.field}>
                            <span className="flex flex-wrap items-center gap-1.5">
                                <span className="font-medium">
                                    {line.field}
                                </span>
                                {line.becomes_do_it ? (
                                    <RoutinePermissionPill
                                        label="Becomes"
                                        permission="do_it"
                                    />
                                ) : null}
                            </span>
                            <span className="flex flex-wrap items-center gap-1.5 text-[13.5px]">
                                <span className="text-muted-foreground line-through">
                                    {line.from}
                                </span>
                                <ArrowRight
                                    className="size-3.5 text-muted-foreground"
                                    aria-label="to"
                                    role="img"
                                />
                                <span>{line.to}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm">
                    {verb} it. {description}
                </p>
            )}
            {change.emails_anyone ? <RoutineEmailsAnyoneWarning /> : null}
        </div>
    );
}
