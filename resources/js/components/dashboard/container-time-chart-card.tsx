import { ContainerDot } from '@/components/containers/container-dot';
import { PageCard } from '@/components/page-card';
import { initialsToneClass } from '@/lib/avatar-tone';
import { formatMinutes } from '@/lib/format-minutes';
import { cn } from '@/lib/utils';

export type TDashboardContainerTime =
    App.Actions.Dashboard.Data.DashboardContainerTimeData;

export interface IContainerTimeChartCardProps {
    allocations: TDashboardContainerTime[];
}

/** Estimated time on your active tasks, as one bar per project. */
export function ContainerTimeChartCard({
    allocations,
}: IContainerTimeChartCardProps) {
    const totalMinutes = allocations.reduce(
        (sum, allocation) => sum + allocation.total_minutes,
        0,
    );

    return (
        <PageCard
            title="Time by project"
            note="Estimated time on your active tasks"
            aside={
                totalMinutes > 0 ? (
                    <span className="text-[13px] font-semibold">
                        {formatMinutes(totalMinutes)}
                    </span>
                ) : null
            }
        >
            {allocations.length === 0 ? (
                <p className="pt-2 text-sm text-muted-foreground">
                    None of your active tasks have an estimate yet. Add one on a
                    task to see where your time goes.
                </p>
            ) : (
                <ul className="pt-2">
                    {allocations.map((allocation) => (
                        <li
                            key={allocation.container_public_id}
                            className="grid min-h-7 grid-cols-[minmax(0,8rem)_minmax(0,1fr)_4rem] items-center gap-3 text-[13.5px] sm:grid-cols-[170px_minmax(0,1fr)_64px]"
                        >
                            <span className="flex min-w-0 items-center gap-2">
                                <ContainerDot
                                    publicId={allocation.container_public_id}
                                />
                                <span className="truncate">
                                    {allocation.container_name}
                                </span>
                            </span>
                            <span
                                aria-hidden
                                className="h-2.5 overflow-hidden rounded-full bg-muted"
                            >
                                <span
                                    className={cn(
                                        'block h-full rounded-full',
                                        initialsToneClass(
                                            allocation.container_public_id,
                                        ),
                                    )}
                                    style={{
                                        width: `${allocation.share_percent}%`,
                                    }}
                                />
                            </span>
                            <span className="text-right text-muted-foreground">
                                {formatMinutes(allocation.total_minutes)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </PageCard>
    );
}
