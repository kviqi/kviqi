import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { cn } from '@/lib/utils';

type TProjectOverview = App.Actions.Container.Data.ProjectOverviewData;

interface IProjectStatusCardProps {
    overview: TProjectOverview;
    /** Opens the project's task list. */
    tasksHref: string;
}

/** How the project is going: tasks done, and the counts worth a look. */
export function ProjectStatusCard({
    overview,
    tasksHref,
}: IProjectStatusCardProps) {
    const total = overview.task_count;
    const percentOf = (count: number): number =>
        total === 0 ? 0 : Math.round((count / total) * 100);
    const donePercent = percentOf(overview.done_count);
    const activePercent = percentOf(overview.active_count);
    const stats = [
        {
            label: 'Overdue',
            value: overview.overdue_count,
            tone: overview.overdue_count > 0 ? 'text-destructive' : undefined,
        },
        { label: 'Stuck a week', value: overview.stuck_count },
        { label: 'Due this week', value: overview.due_this_week_count },
        { label: 'Unassigned', value: overview.unassigned_count },
    ];

    return (
        <PageCard
            title="How it's going"
            aside={
                <Link
                    href={tasksHref}
                    className="text-[13px] font-semibold text-primary hover:underline"
                >
                    All tasks
                </Link>
            }
        >
            {total === 0 ? (
                <p className="mt-3 text-sm text-muted-foreground">
                    No tasks yet. Add the first one under Tasks.
                </p>
            ) : (
                <>
                    <div className="mt-3.5">
                        <div className="mb-1.5 flex justify-between text-[13px] text-muted-foreground">
                            <span>
                                <b className="text-foreground">
                                    {overview.done_count}
                                </b>{' '}
                                of {total} tasks done
                            </span>
                            <span>{donePercent}%</span>
                        </div>
                        <div
                            role="img"
                            aria-label={`${overview.done_count} of ${total} tasks done, ${overview.active_count} in progress`}
                            className="flex h-2 overflow-hidden rounded-full bg-muted"
                        >
                            <span
                                className="bg-emerald-600 dark:bg-emerald-500"
                                style={{ width: `${donePercent}%` }}
                            />
                            <span
                                className="bg-blue-500"
                                style={{ width: `${activePercent}%` }}
                            />
                        </div>
                    </div>
                    <dl className="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        {stats.map((stat) => (
                            <div
                                key={stat.label}
                                className="flex flex-col-reverse gap-1 rounded-[10px] bg-muted/60 px-3.5 py-3"
                            >
                                <dt className="text-[13px] text-muted-foreground">
                                    {stat.label}
                                </dt>
                                <dd
                                    className={cn(
                                        'text-[22px] leading-tight font-bold',
                                        stat.tone,
                                    )}
                                >
                                    {stat.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </>
            )}
        </PageCard>
    );
}
