import type { ReactNode } from 'react';
import { useMemo, useState } from 'react';
import type {
    ITaskSheetFormState,
    TTaskSheetField,
} from '@/components/containers/build-task-update-payload';
import { TaskSheetTaskPanel } from '@/components/containers/task-sheet-task-panel';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { ProjectFileSheet } from '@/components/project-files/project-file-sheet';
import {
    TaskFilesActionsContext,
    TaskFilesContext,
} from '@/components/project-files/task-files-context';
import { TaskConversationPanel } from '@/components/task-comments/task-conversation-panel';
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';
import { useTaskFiles } from '@/hooks/use-task-files';
import { useTaskViewPreference } from '@/hooks/use-task-view-preference';
import { cn } from '@/lib/utils';

export interface ITaskSheetBodyProps {
    task: TContainerTaskData;
    container: TContainerData;
    form: ITaskSheetFormState;
    changedFields: TTaskSheetField[];
    subtasksRefreshToken: number;
    onFieldChange<K extends keyof ITaskSheetFormState>(
        key: K,
        value: ITaskSheetFormState[K],
    ): void;
    onOpenSubtask?(subtask: App.Actions.Task.Data.TaskData): void;
    onSave(): void;
    /** Under the details only, while there are unsaved edits. */
    saveBar: ReactNode;
    agentRuns: IUseAgentRunsReturn;
    currentUserEmail: string | null;
}

/**
 * Details on the left and the conversation on the right, each scrolling on
 * its own. When the sheet or modal is narrow, the conversation goes under
 * the details and the whole body scrolls. The modal gives details more room.
 */
export function TaskSheetBody({
    task,
    container,
    form,
    changedFields,
    subtasksRefreshToken,
    onFieldChange,
    onOpenSubtask,
    onSave,
    saveBar,
    agentRuns,
    currentUserEmail,
}: ITaskSheetBodyProps) {
    const { taskViewPreference } = useTaskViewPreference();
    const taskFiles = useTaskFiles(task.public_id);
    const [openFileId, setOpenFileId] = useState<string | null>(null);
    const { put, attachToComment, refetch } = taskFiles;
    // Stays the same while the files change, so the conversation doesn't re-render for them.
    const fileActions = useMemo(
        () => ({ openFile: setOpenFileId, put, attachToComment }),
        [attachToComment, put],
    );

    return (
        <TaskFilesActionsContext.Provider value={fileActions}>
            <TaskFilesContext.Provider value={taskFiles}>
                <div className="flex min-h-0 flex-1 flex-col overflow-y-auto border-t border-border @4xl/task:flex-row @4xl/task:overflow-hidden">
                    <form
                        aria-label="Task details"
                        onSubmit={(event) => {
                            event.preventDefault();
                            onSave();
                        }}
                        className={cn(
                            'flex shrink-0 flex-col @4xl/task:min-h-0',
                            taskViewPreference === 'modal'
                                ? '@4xl/task:w-[61%]'
                                : '@4xl/task:w-[55%]',
                        )}
                    >
                        <TaskSheetTaskPanel
                            task={task}
                            container={container}
                            form={form}
                            changedFields={changedFields}
                            subtasksRefreshToken={subtasksRefreshToken}
                            onFieldChange={onFieldChange}
                            onOpenSubtask={onOpenSubtask}
                        />
                        {saveBar}
                    </form>
                    <div className="flex min-h-[520px] min-w-0 flex-1 flex-col border-t border-border @4xl/task:min-h-0 @4xl/task:border-t-0 @4xl/task:border-l">
                        <TaskConversationPanel
                            taskPublicId={task.public_id}
                            members={container.users}
                            currentUserEmail={currentUserEmail}
                            initialCommentsCount={task.comments_count}
                            agentRuns={agentRuns}
                        />
                    </div>
                </div>
                <ProjectFileSheet
                    filePublicId={openFileId}
                    onClose={() => setOpenFileId(null)}
                    onChanged={() => void refetch()}
                />
            </TaskFilesContext.Provider>
        </TaskFilesActionsContext.Provider>
    );
}
