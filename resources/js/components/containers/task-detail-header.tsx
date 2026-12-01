import type { ReactNode } from 'react';
import type { ITaskSheetFormState } from '@/components/containers/build-task-update-payload';
import { TaskSheetQuickChips } from '@/components/containers/task-sheet-quick-chips';
import { TaskSheetTitle } from '@/components/containers/task-sheet-title';
import { TaskSheetTopLine } from '@/components/containers/task-sheet-top-line';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import type { User } from '@/types';

export interface ITaskDetailHeaderProps {
    task: TContainerTaskData;
    container: TContainerData;
    currentUser: User | null;
    form: ITaskSheetFormState;
    statuses: TStatusData[];
    onFieldChange<K extends keyof ITaskSheetFormState>(
        key: K,
        value: ITaskSheetFormState[K],
    ): void;
    /** Buttons in the top line beside copy link and close. */
    actions: { moreMenu: ReactNode; viewSwitch: ReactNode };
    /** The teal strip while an agent works on the task. */
    agentStrip: ReactNode;
    titleId?: string;
    descriptionId?: string;
    onClose(): void;
}

/**
 * Where the task lives and its actions, the title, the chips (type and
 * status, assignees, due date, source message), and the agent at work.
 */
export function TaskDetailHeader({
    task,
    container,
    currentUser,
    form,
    statuses,
    onFieldChange,
    actions,
    agentStrip,
    titleId,
    descriptionId,
    onClose,
}: ITaskDetailHeaderProps) {
    return (
        <header className="shrink-0 px-4 pt-3 pb-3.5 sm:pr-4 sm:pl-7">
            <div className="-mr-2 sm:mr-0">
                <TaskSheetTopLine
                    taskPublicId={task.public_id}
                    type={form.type}
                    container={container}
                    moreMenu={actions.moreMenu}
                    viewSwitch={actions.viewSwitch}
                    onClose={onClose}
                />
            </div>
            <div className="mt-2 sm:mr-3">
                <TaskSheetTitle
                    title={form.title}
                    titleId={titleId}
                    onTitleChange={(value) => onFieldChange('title', value)}
                />
            </div>
            <p id={descriptionId} className="sr-only">
                View and edit the task, and talk about it.
            </p>
            <div className="mt-2.5">
                <TaskSheetQuickChips
                    task={task}
                    container={container}
                    currentUser={currentUser}
                    statuses={statuses}
                    form={form}
                    onStatusChange={(statusKey) =>
                        onFieldChange('statusKey', statusKey)
                    }
                    onTypeChange={(type) => onFieldChange('type', type)}
                    onDueDateChange={(dueDate) =>
                        onFieldChange('dueDate', dueDate)
                    }
                />
            </div>
            {agentStrip}
        </header>
    );
}
