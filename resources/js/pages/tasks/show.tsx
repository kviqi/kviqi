import { Head, router, setLayoutProps } from '@inertiajs/react';
import { mapTaskDataToContainerTaskData } from '@/components/containers/map-task-data-to-container-task';
import { TaskDetail } from '@/components/containers/task-detail';
import type { TContainerData } from '@/components/containers/types';
import { show as showContainer } from '@/routes/containers';
import { show as showTask } from '@/routes/tasks';

interface ITaskShowPageProps {
    task: App.Actions.Task.Data.TaskData;
    container: TContainerData;
}

export default function TaskShowPage({ task, container }: ITaskShowPageProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: container.name,
                href: showContainer(container.public_id),
            },
            { title: task.title, href: '#' },
        ],
    });

    /** Closing goes to the container, unless a delete already went there. */
    const handleOpenChange = (open: boolean): void => {
        if (
            !open &&
            window.location.pathname === showTask.url(task.public_id)
        ) {
            router.visit(showContainer(container.public_id));
        }
    };

    return (
        <>
            <Head title={task.title} />
            <TaskDetail
                task={mapTaskDataToContainerTaskData(task, container)}
                container={container}
                open
                onOpenChange={handleOpenChange}
            />
        </>
    );
}
