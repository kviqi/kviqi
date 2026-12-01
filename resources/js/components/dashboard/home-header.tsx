import { usePage } from '@inertiajs/react';
import { greetingFor, homeSummary } from '@/components/dashboard/home-summary';
import { NextTodoControl } from '@/components/todos/next-todo-control';
import { useNow } from '@/hooks/use-now';

type TDashboardAssignedTask =
    App.Actions.Dashboard.Data.DashboardAssignedTaskData;

export interface IHomeHeaderProps {
    assignedTasks: TDashboardAssignedTask[];
    /** All your assigned tasks, beyond the ones Home lists. */
    assignedTotal: number;
}

/** Today's date, a greeting, one line on your tasks, and your next todo. */
export function HomeHeader({ assignedTasks, assignedTotal }: IHomeHeaderProps) {
    const { auth } = usePage().props;
    const now = useNow();
    const firstName = auth.user.name.split(' ')[0] ?? auth.user.name;

    return (
        <header className="flex flex-col gap-4 md:flex-row md:items-end">
            <div className="min-w-0 flex-1">
                <p className="min-h-5 text-[13px] font-semibold text-muted-foreground">
                    {now
                        ? now.toLocaleDateString(undefined, {
                              weekday: 'long',
                              day: 'numeric',
                              month: 'long',
                          })
                        : null}
                </p>
                <h1 className="mt-1 text-2xl font-bold">
                    {greetingFor(now)}, {firstName}
                </h1>
                <p className="mt-1 text-[14.5px] text-muted-foreground">
                    {homeSummary(assignedTasks, assignedTotal, now)}
                </p>
            </div>
            <NextTodoControl variant="pill" />
        </header>
    );
}
