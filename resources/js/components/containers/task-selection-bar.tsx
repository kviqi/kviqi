import { X } from 'lucide-react';
import { useState } from 'react';
import { TaskSelectionAskAgentButton } from '@/components/containers/task-selection-ask-agent-button';
import { TaskSelectionBarActions } from '@/components/containers/task-selection-bar-actions';
import {
    TaskSelectionBarButton,
    TaskSelectionBarDivider,
} from '@/components/containers/task-selection-bar-button';
import { useTaskSelection } from '@/components/containers/task-selection-context';
import { TaskSelectionDeleteDialog } from '@/components/containers/task-selection-delete-dialog';
import {
    isOverBulkLimit,
    TaskSelectionLimitHint,
} from '@/components/containers/task-selection-limit-hint';
import { TaskSelectionPhoneBar } from '@/components/containers/task-selection-phone-bar';
import type { TContainerData } from '@/components/containers/types';
import { useBulkTaskActions } from '@/hooks/use-bulk-task-actions';

export interface ITaskSelectionBarProps {
    container: TContainerData;
    /** "Ask an agent": opens the chat panel, which takes the selected tasks. */
    onAskAgent(): void;
}

/**
 * The dark bar that floats at the bottom of the list while tasks are
 * selected, with every change they can take at once. Phones get four
 * buttons and a sheet instead.
 */
export function TaskSelectionBar({
    container,
    onAskAgent,
}: ITaskSelectionBarProps) {
    const { selectedTasks: tasks, clear } = useTaskSelection();
    const count = tasks.length;
    const actions = useBulkTaskActions(container.public_id);
    const [deleteOpen, setDeleteOpen] = useState(false);

    if (count === 0) {
        return null;
    }

    const isOverLimit = isOverBulkLimit(count);
    const shared = {
        container,
        tasks,
        actions,
        onDelete: () => setDeleteOpen(true),
        isOverLimit,
    };

    return (
        <div className="pointer-events-none sticky bottom-0 z-30 h-[88px] shrink-0 md:h-24">
            <div className="absolute inset-x-0 bottom-0 flex flex-col items-center px-3 pb-3 md:bottom-6 md:px-6 md:pb-0">
                {isOverLimit ? (
                    <TaskSelectionLimitHint className="mb-2 rounded-lg bg-sidebar px-3 py-1.5 text-sidebar-foreground shadow-dialog md:hidden" />
                ) : null}
                <div
                    role="toolbar"
                    aria-label={`${count} selected tasks`}
                    className="@container pointer-events-auto relative hidden h-14 w-full max-w-[1040px] animate-in items-center gap-0.5 rounded-xl bg-sidebar px-2 text-sidebar-foreground shadow-dialog duration-200 fade-in slide-in-from-bottom-4 md:flex"
                >
                    <TaskSelectionBarButton
                        icon={X}
                        label="Clear selection"
                        iconOnly
                        onClick={clear}
                    />
                    <span className="px-1.5 text-[14px] font-semibold whitespace-nowrap text-sidebar-strong">
                        {count} selected
                    </span>
                    {isOverLimit ? (
                        <TaskSelectionLimitHint className="px-1.5 text-sidebar-foreground/70" />
                    ) : null}
                    <TaskSelectionBarDivider />
                    <TaskSelectionBarActions {...shared} />
                    <span className="flex-1" />
                    <TaskSelectionAskAgentButton onClick={onAskAgent} />
                </div>
                <TaskSelectionPhoneBar {...shared} onAskAgent={onAskAgent} />
            </div>
            <TaskSelectionDeleteDialog
                open={deleteOpen}
                tasks={tasks}
                isDeleting={actions.isProcessing}
                onOpenChange={setDeleteOpen}
                onConfirm={() =>
                    actions.deleteTasks(() => setDeleteOpen(false))
                }
            />
        </div>
    );
}
