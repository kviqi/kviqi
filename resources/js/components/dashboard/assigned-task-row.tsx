import { Link } from '@inertiajs/react';
import { ContainerDot } from '@/components/containers/container-dot';
import { StatusRing } from '@/components/status-sets/status-ring';
import { daysFromToday, formatTaskDueDate } from '@/lib/dates';
import { formatMinutes } from '@/lib/format-minutes';
import { cn } from '@/lib/utils';
import { show as showTask } from '@/routes/tasks';

export type TDashboardAssignedTask =
    App.Actions.Dashboard.Data.DashboardAssignedTaskData;

export interface IAssignedTaskRowProps {
    task: TDashboardAssignedTask;
    now: Date | null;
}

/** One assigned task on Home: status, title, project, due date, estimate. */
export function AssignedTaskRow({ task, now }: IAssignedTaskRowProps) {
    const days =
        task.due_date && now ? daysFromToday(task.due_date, now) : null;

    return (
        <li>
            <Link
                href={showTask(task.public_id)}
                prefetch
                className="grid min-h-11 grid-cols-[22px_minmax(0,1fr)_auto] items-center gap-x-2.5 rounded-[7px] px-2.5 py-1.5 text-[14.5px] transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-10 md:grid-cols-[22px_minmax(0,1fr)_156px_70px_60px] md:py-0"
            >
                <span className="flex items-center">
                    <StatusRing
                        type={task.status_type}
                        color={task.status_color || null}
                    />
                    <span className="sr-only">{task.status_name}: </span>
                </span>
                <span className="flex min-w-0 flex-col md:contents">
                    <span className="truncate font-medium">{task.title}</span>
                    <span className="flex min-w-0 items-center gap-[7px] text-[13px] text-muted-foreground">
                        <ContainerDot
                            publicId={task.container_public_id}
                            className="size-2"
                        />
                        <span className="truncate">{task.container_name}</span>
                    </span>
                </span>
                <span
                    className={cn(
                        'text-[13.5px] whitespace-nowrap',
                        task.due_date === null && 'text-muted-foreground',
                        days !== null &&
                            days < 0 &&
                            'font-medium text-destructive',
                        days === 0 && 'font-medium',
                    )}
                >
                    {task.due_date
                        ? formatTaskDueDate(task.due_date, now)
                        : 'No date'}
                </span>
                <span className="hidden text-right text-[13px] text-muted-foreground md:block">
                    {task.time_estimate_minutes !== null
                        ? formatMinutes(task.time_estimate_minutes)
                        : '—'}
                </span>
            </Link>
        </li>
    );
}
