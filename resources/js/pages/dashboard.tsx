import { Head } from '@inertiajs/react';
import { AssignedTasksCard } from '@/components/dashboard/assigned-tasks-card';
import { ContainerTimeChartCard } from '@/components/dashboard/container-time-chart-card';
import { HomeHeader } from '@/components/dashboard/home-header';
import { QuoteOfTheDay } from '@/components/dashboard/quote-of-the-day';
import { StandupCard } from '@/components/dashboard/standup-card';
import { TodosCard } from '@/components/dashboard/todos-card';
import { dashboard } from '@/routes';

type TDashboardStats = App.Actions.Dashboard.Data.DashboardStatsData;
type TStandupDashboard = App.Actions.Standup.Data.StandupDashboardData;

interface IDashboardPageProps {
    stats: TDashboardStats;
    standup: TStandupDashboard;
}

export default function Dashboard({ stats, standup }: IDashboardPageProps) {
    return (
        <>
            <Head title="Home" />
            <div className="min-h-full bg-background px-4 pt-6 pb-8 md:px-8">
                <HomeHeader
                    assignedTasks={stats.assigned_tasks}
                    assignedTotal={stats.assigned_total}
                />
                <div className="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_364px]">
                    <div className="flex min-w-0 flex-col gap-4">
                        <AssignedTasksCard tasks={stats.assigned_tasks} />
                        <ContainerTimeChartCard
                            allocations={stats.container_time_allocations}
                        />
                    </div>
                    <div className="flex min-w-0 flex-col gap-4">
                        <TodosCard todos={stats.todos} />
                        <StandupCard standup={standup} />
                        <QuoteOfTheDay />
                    </div>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Home',
            href: dashboard(),
        },
    ],
};
