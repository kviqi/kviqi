import { Head, setLayoutProps } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { ContainerBriefPanel } from '@/components/containers/container-brief-panel';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ContainerTasksToolbar } from '@/components/containers/container-tasks-toolbar';
import { ContainerViewSwitcher } from '@/components/containers/container-view-switcher';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import { TaskKanbanBoard } from '@/components/containers/task-kanban-board';
import { TaskListCustomizeSheet } from '@/components/containers/task-list-customize-sheet';
import { TaskStatusBoard } from '@/components/containers/task-status-board';
import type {
    TContainerData,
    TContainerSavedViewData,
    TContainerTaskData,
    TStatusSummary,
    TTeamData,
} from '@/components/containers/types';
import { useContainerTaskViews } from '@/hooks/use-container-task-views';
import { useNow } from '@/hooks/use-now';
import { useTaskListColumns } from '@/hooks/use-task-list-columns';
import { normalizeContainerTasks } from '@/lib/container-task-board-query';
import { hasSprintEnded } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { show as showContainer } from '@/routes/containers';

interface IContainerTasksPageProps {
    container: TContainerData;
    tasks: TContainerTaskData[];
    include_done: boolean;
    status_summaries: TStatusSummary[];
    saved_view: TContainerSavedViewData | null;
    teams: TTeamData[] | { data: TTeamData[] };
    /** Left out for a project, which shows its brief on its overview. */
    container_brief?: App.Actions.ContainerBrief.Data.ContainerBriefStateData;
}

export default function ContainerTasksPage({
    container,
    tasks,
    include_done: includeDone,
    status_summaries: statusSummaries,
    saved_view: savedView,
    teams,
    container_brief: containerBrief,
}: IContainerTasksPageProps) {
    const [customizeOpen, setCustomizeOpen] = useState(false);
    const [draftStatusKey, setDraftStatusKey] = useState<string | null>(null);
    const { visibleColumns, isColumnVisible, setColumnVisible } =
        useTaskListColumns();
    const {
        savedViews,
        teamOptions,
        view,
        setView,
        setShowDone,
        layout,
        filterSummary,
    } = useContainerTaskViews({ container, includeDone, savedView, teams });
    const taskItems = normalizeContainerTasks(tasks);
    const isBoard = layout === 'board';
    const now = useNow();
    const canAddTasks = !hasSprintEnded(container, now);
    const firstOpenStatus = container.status_set.statuses.find(
        (status) => status.type === 'open',
    );
    const draft = useMemo<ITaskDraftControl>(
        () => ({
            statusKey: draftStatusKey,
            onStatusKeyChange: setDraftStatusKey,
        }),
        [draftStatusKey],
    );

    setLayoutProps({
        breadcrumbs: [
            {
                title: container.name,
                href: showContainer(container.public_id),
            },
        ],
        // The board fills the screen and its lanes scroll their own cards.
        fullHeight: isBoard,
    });

    return (
        <>
            <Head title={`${container.name} Tasks`} />
            <div
                className={cn(
                    'bg-background px-4 pt-4 pb-6 md:px-6 md:pt-[18px]',
                    // Only a screen too short for the board scrolls the page.
                    isBoard
                        ? 'flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-y-contain *:shrink-0'
                        : 'min-h-full',
                )}
            >
                <ContainerPageHeader
                    container={container}
                    statusSummaries={statusSummaries}
                    includeDone={includeDone}
                    isFiltered={filterSummary !== null}
                    onNewTask={
                        canAddTasks && firstOpenStatus
                            ? () => setDraftStatusKey(firstOpenStatus.key)
                            : undefined
                    }
                />
                <ProjectTabs container={container} />
                {container.type !== 'project' && containerBrief ? (
                    <ContainerBriefPanel
                        containerPublicId={container.public_id}
                        brief={containerBrief}
                    />
                ) : null}
                <ContainerTasksToolbar
                    includeDone={includeDone}
                    onIncludeDoneChange={setShowDone}
                    onCustomize={
                        layout === 'list'
                            ? () => setCustomizeOpen(true)
                            : undefined
                    }
                >
                    <ContainerViewSwitcher
                        container={container}
                        teams={teamOptions}
                        view={view}
                        savedViews={savedViews}
                        filterSummary={filterSummary}
                        onViewChange={setView}
                    />
                </ContainerTasksToolbar>
                {isBoard ? (
                    <TaskKanbanBoard
                        container={container}
                        tasks={taskItems}
                        statusSummaries={statusSummaries}
                        includeDone={includeDone}
                        canAddTasks={canAddTasks}
                        draft={draft}
                    />
                ) : (
                    <TaskStatusBoard
                        container={container}
                        tasks={taskItems}
                        statusSummaries={statusSummaries}
                        visibleColumns={visibleColumns}
                        includeDone={includeDone}
                        canAddTasks={canAddTasks}
                        draft={draft}
                    />
                )}
                <TaskListCustomizeSheet
                    open={customizeOpen}
                    onOpenChange={setCustomizeOpen}
                    isColumnVisible={isColumnVisible}
                    onColumnVisibleChange={setColumnVisible}
                />
            </div>
        </>
    );
}
