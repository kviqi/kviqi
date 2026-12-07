import { ArrowRightLeft, MoreHorizontal, Sparkles } from 'lucide-react';
import { useState } from 'react';
import type { ITaskSelectionActionsProps } from '@/components/containers/task-selection-bar-actions';
import { TaskSelectionContainerMenu } from '@/components/containers/task-selection-container-menu';
import { TaskSelectionPhoneTile } from '@/components/containers/task-selection-phone-buttons';
import { TaskSelectionPhoneSheet } from '@/components/containers/task-selection-phone-sheet';
import { TaskSelectionStatusMenu } from '@/components/containers/task-selection-status-menu';

export interface ITaskSelectionPhoneBarProps extends ITaskSelectionActionsProps {
    onAskAgent(): void;
}

/** The phone's bar: Status, Move, Ask agent and More, pinned above the bottom. */
export function TaskSelectionPhoneBar(props: ITaskSelectionPhoneBarProps) {
    const {
        container,
        tasks,
        actions,
        onAskAgent,
        isOverLimit = false,
    } = props;
    const [sheetOpen, setSheetOpen] = useState(false);

    return (
        <div
            role="toolbar"
            aria-label={`${tasks.length} selected tasks`}
            className="pointer-events-auto flex w-full animate-in gap-1 rounded-xl bg-sidebar p-1 pb-[max(0.25rem,env(safe-area-inset-bottom))] text-sidebar-foreground shadow-dialog duration-200 fade-in slide-in-from-bottom-4 md:hidden"
        >
            <fieldset disabled={isOverLimit} className="contents">
                <TaskSelectionStatusMenu
                    variant="tile"
                    statuses={container.status_set.statuses}
                    tasks={tasks}
                    onSelect={actions.setStatus}
                />
                <TaskSelectionContainerMenu
                    variant="tile"
                    icon={ArrowRightLeft}
                    label="Move"
                    initialMode="move"
                    container={container}
                    taskCount={tasks.length}
                    actions={actions}
                />
            </fieldset>
            <TaskSelectionPhoneTile
                icon={Sparkles}
                label="Ask agent"
                isPrimary
                onClick={onAskAgent}
            />
            <TaskSelectionPhoneTile
                icon={MoreHorizontal}
                label="More"
                aria-haspopup="dialog"
                disabled={isOverLimit}
                onClick={() => setSheetOpen(true)}
            />
            <TaskSelectionPhoneSheet
                {...props}
                open={sheetOpen}
                onOpenChange={setSheetOpen}
            />
        </div>
    );
}
