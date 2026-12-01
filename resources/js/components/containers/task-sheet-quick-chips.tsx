import { TaskAssignBox } from '@/components/containers/task-assign-box';
import { assigneeSummary } from '@/components/containers/task-assign-box-parts';
import { isFinishedStatus } from '@/components/containers/task-list-format';
import { TaskSheetDueDateChip } from '@/components/containers/task-sheet-due-date-chip';
import { TaskSheetStatusChip } from '@/components/containers/task-sheet-status-chip';
import { TaskSourceMessageChip } from '@/components/containers/task-source-message-chip';
import type {
    TContainerData,
    TContainerTaskData,
    TStatusData,
} from '@/components/containers/types';
import type { User } from '@/types';

type TTaskType = TContainerTaskData['type'];

export interface ITaskSheetQuickChipsProps {
    task: TContainerTaskData;
    container: TContainerData;
    currentUser: User | null;
    statuses: TStatusData[];
    form: { statusKey: string; type: TTaskType; dueDate: string };
    onStatusChange(statusKey: string): void;
    onTypeChange(type: TTaskType): void;
    onDueDateChange(dueDate: string): void;
}

/**
 * Type and status (one menu), assignees, due date and source message, right
 * under the title.
 */
export function TaskSheetQuickChips({
    task,
    container,
    currentUser,
    statuses,
    form,
    onStatusChange,
    onTypeChange,
    onDueDateChange,
}: ITaskSheetQuickChipsProps) {
    const status =
        statuses.find((option) => option.key === form.statusKey) ??
        task.viewed_status;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <TaskSheetStatusChip
                status={status}
                statuses={statuses}
                type={form.type}
                onStatusChange={onStatusChange}
                onTypeChange={onTypeChange}
            />
            {currentUser ? (
                <TaskAssignBox
                    task={task}
                    containerPublicId={container.public_id}
                    eligibleUsers={container.users}
                    currentUser={currentUser}
                    chip
                />
            ) : (
                <span className="inline-flex h-7 max-w-full items-center rounded-[7px] border border-border px-2.5 text-[13px] text-muted-foreground">
                    <span className="truncate">
                        {assigneeSummary(task.assignees, null)}
                    </span>
                </span>
            )}
            <TaskSheetDueDateChip
                dueDate={form.dueDate}
                isFinished={isFinishedStatus(status)}
                onDueDateChange={onDueDateChange}
            />
            <TaskSourceMessageChip taskPublicId={task.public_id} />
        </div>
    );
}
