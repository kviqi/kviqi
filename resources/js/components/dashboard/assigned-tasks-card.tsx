import { AssignedTaskRow } from '@/components/dashboard/assigned-task-row';
import type { TDashboardAssignedTask } from '@/components/dashboard/assigned-task-row';
import { PageCard } from '@/components/page-card';
import { useNow } from '@/hooks/use-now';
import { groupByDue } from '@/lib/due-groups';
import { cn } from '@/lib/utils';

export interface IAssignedTasksCardProps {
    tasks: TDashboardAssignedTask[];
}

/**
 * Your active tasks across projects, grouped Overdue, Today, This week and
 * Later by when they are due, with undated tasks under Later.
 */
export function AssignedTasksCard({ tasks }: IAssignedTasksCardProps) {
    const now = useNow();

    return (
        <PageCard
            title="Assigned to you"
            note="Active tasks across your projects"
            className="px-2 pb-2"
            headerClassName="px-2.5"
        >
            {tasks.length === 0 ? (
                <p className="px-2 pt-3 pb-2 text-sm text-muted-foreground">
                    Nothing is assigned to you right now. Tasks you are given
                    show up here, soonest first.
                </p>
            ) : now === null ? (
                <ul className="pt-2">
                    {tasks.map((task) => (
                        <AssignedTaskRow
                            key={task.public_id}
                            task={task}
                            now={now}
                        />
                    ))}
                </ul>
            ) : (
                <ul>
                    {groupByDue(tasks, (task) => task.due_date, now, {
                        undatedAs: 'later',
                    }).map(({ group, label, items }) => (
                        <li key={group}>
                            <h3 className="flex items-center gap-2 px-2.5 pt-3 pb-1 text-[13px] font-semibold">
                                <span
                                    className={cn(
                                        group === 'overdue'
                                            ? 'text-destructive'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {label}
                                </span>
                                <span className="font-medium text-muted-foreground/80">
                                    {items.length}
                                </span>
                            </h3>
                            <ul>
                                {items.map((task) => (
                                    <AssignedTaskRow
                                        key={task.public_id}
                                        task={task}
                                        now={now}
                                    />
                                ))}
                            </ul>
                        </li>
                    ))}
                </ul>
            )}
        </PageCard>
    );
}
