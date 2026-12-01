import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { RoutineCreator } from '@/components/routines/routine-creator';
import { RoutineDeliveryLink } from '@/components/routines/routine-delivery-link';
import { RoutineDetailRow } from '@/components/routines/routine-detail-row';
import { useNow } from '@/hooks/use-now';
import { formatRoutineTime, routinePermissionsText } from '@/lib/routines';
import { show as showContainer } from '@/routes/containers';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutineDetailsCardProps {
    routine: TRoutineData;
}

/** "Settings": when it runs next and last, what it covers, what it may do and where its answer goes. */
export function RoutineDetailsCard({ routine }: IRoutineDetailsCardProps) {
    const now = useNow();

    return (
        <PageCard title="Settings">
            <dl className="mt-2 grid gap-2.5 text-sm">
                <RoutineDetailRow label="Next run">
                    {routine.status === 'active' && routine.next_run_at ? (
                        <time
                            dateTime={routine.next_run_at}
                            suppressHydrationWarning
                        >
                            {formatRoutineTime(routine.next_run_at, now)}
                        </time>
                    ) : (
                        'Not while it’s paused'
                    )}
                </RoutineDetailRow>
                <RoutineDetailRow label="Last run">
                    {routine.last_run_at ? (
                        <time
                            dateTime={routine.last_run_at}
                            suppressHydrationWarning
                        >
                            {formatRoutineTime(routine.last_run_at, now)}
                        </time>
                    ) : (
                        'Not yet'
                    )}
                    {routine.failure_count > 0
                        ? ` · ${routine.failure_count} failed in a row`
                        : null}
                </RoutineDetailRow>
                <RoutineDetailRow label="Time zone">
                    {routine.schedule.timezone}
                </RoutineDetailRow>
                <RoutineDetailRow label="Scope">
                    {routine.scope ? (
                        <Link
                            href={showContainer(routine.scope.public_id)}
                            className="font-medium hover:underline"
                        >
                            {routine.scope.name}
                        </Link>
                    ) : (
                        'None: workspace-wide projects'
                    )}
                </RoutineDetailRow>
                <RoutineDetailRow label="May do">
                    {routinePermissionsText(routine.permissions)}
                </RoutineDetailRow>
                {routine.permissions.email === 'off' ? null : (
                    <RoutineDetailRow label="May email">
                        {routine.allowed_recipients?.length
                            ? routine.allowed_recipients.join(', ')
                            : 'Anyone'}
                    </RoutineDetailRow>
                )}
                <RoutineDetailRow label="Delivers to">
                    <RoutineDeliveryLink routine={routine} />
                </RoutineDetailRow>
                <RoutineDetailRow label="Skills">
                    {routine.skill_names.length > 0 ? (
                        <span className="font-mono text-[13px]">
                            {routine.skill_names.join(', ')}
                        </span>
                    ) : (
                        'None named'
                    )}
                </RoutineDetailRow>
                {routine.created_by ? (
                    <RoutineDetailRow label="Proposed by">
                        <RoutineCreator creator={routine.created_by} />
                    </RoutineDetailRow>
                ) : null}
            </dl>
        </PageCard>
    );
}
