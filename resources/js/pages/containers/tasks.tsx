import { Head, setLayoutProps, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { ContainerBriefPanel } from '@/components/containers/container-brief-panel';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ContainerTasksToolbar } from '@/components/containers/container-tasks-toolbar';
import { ContainerViewSwitcher } from '@/components/containers/container-view-switcher';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import { TaskAgentChatPanel } from '@/components/containers/task-agent-chat-panel';
import { TaskAgentChatToggle } from '@/components/containers/task-agent-chat-toggle';
import type { ITaskDraftControl } from '@/components/containers/task-draft';
import { TaskKanbanBoard } from '@/components/containers/task-kanban-board';
import { TaskListCustomizeSheet } from '@/components/containers/task-list-customize-sheet';
import { TaskSelectionBar } from '@/components/containers/task-selection-bar';
import { TaskSelectionProvider } from '@/components/containers/task-selection-context';
import { TaskSelectionPhoneHeader } from '@/components/containers/task-selection-phone-header';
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
import { useTaskAgentChatToggle } from '@/hooks/use-task-agent-chat-toggle';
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

interface IChatPanelPageProps {
    /** Unread messages in your chats here, for the chat toggle; loads after the page. */
    chat_unread_count?: number;
    [key: string]: unknown;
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
    const chatPanel = useTaskAgentChatToggle(container.public_id);
    const { chat_unread_count: chatUnreadCount } =
        usePage<IChatPanelPageProps>().props;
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
        <TaskSelectionProvider
            tasks={taskItems}
            statuses={container.status_set.statuses}
        >
            <Head title={`${container.name} Tasks`} />
            <div
                className={cn(
                    'flex',
                    isBoard ? 'min-h-0 flex-1' : 'min-h-full',
                )}
            >
                <div
                    className={cn(
                        'min-w-0 flex-1 bg-background px-4 pt-4 pb-6 md:px-6 md:pt-[18px]',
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
                        chatToggle={
                            <TaskAgentChatToggle
                                isOpen={chatPanel.isOpen}
                                unreadCount={chatUnreadCount}
                                onToggle={chatPanel.toggle}
                            />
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
                    {isBoard ? null : (
                        // In the list's column, so it never covers the chat panel.
                        <TaskSelectionBar
                            container={container}
                            onAskAgent={() => chatPanel.open({ focus: true })}
                        />
                    )}
                </div>
                {chatPanel.isOpen ? (
                    <TaskAgentChatPanel
                        container={container}
                        agentChat={chatPanel.agentChat}
                        isFocusRequested={chatPanel.isFocusRequested}
                        onFocused={chatPanel.onFocused}
                        onClose={chatPanel.close}
                    />
                ) : null}
            </div>
            {isBoard ? null : <TaskSelectionPhoneHeader />}
        </TaskSelectionProvider>
    );
}
