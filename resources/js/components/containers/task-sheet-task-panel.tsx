import type {
    ITaskSheetFormState,
    TTaskSheetField,
} from '@/components/containers/build-task-update-payload';
import { TaskDescriptionEditor } from '@/components/containers/task-description-editor';
import { TaskPropertyGrid } from '@/components/containers/task-property-grid';
import { TaskSheetReadonlyDetails } from '@/components/containers/task-sheet-readonly-details';
import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import { TaskSubtasksSection } from '@/components/containers/task-subtasks-section';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { useTaskFilesActions } from '@/components/project-files/task-files-context';
import { TaskFilesSection } from '@/components/project-files/task-files-section';
import { TaskPullRequestsSection } from '@/components/pull-requests/task-pull-requests-section';

export interface ITaskSheetTaskPanelProps {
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
}

/**
 * The details column: properties, description, subtasks, files, pull requests, and
 * the read-only details last. It scrolls on its own beside the conversation.
 */
export function TaskSheetTaskPanel({
    task,
    container,
    form,
    changedFields,
    subtasksRefreshToken,
    onFieldChange,
    onOpenSubtask,
}: ITaskSheetTaskPanelProps) {
    const fileActions = useTaskFilesActions();

    return (
        <div className="@container/details flex flex-col gap-5 px-4 pt-4 pb-8 sm:px-7 @4xl/task:min-h-0 @4xl/task:flex-1 @4xl/task:overflow-y-auto">
            <TaskPropertyGrid
                task={task}
                container={container}
                form={form}
                changedFields={changedFields}
                onFieldChange={onFieldChange}
            />

            <section aria-labelledby="task-description-heading">
                <TaskSheetSectionHeading
                    id="task-description-heading"
                    className="mb-1.5"
                >
                    <label htmlFor="task-description">Description</label>
                </TaskSheetSectionHeading>
                <TaskDescriptionEditor
                    id="task-description"
                    value={form.description}
                    onChange={(value) => onFieldChange('description', value)}
                    onPasteImages={fileActions?.uploadPastedImages}
                />
            </section>

            {!task.is_subtask ? (
                <TaskSubtasksSection
                    parentTaskPublicId={task.public_id}
                    container={container}
                    enabled
                    onOpenSubtask={onOpenSubtask}
                    refreshToken={subtasksRefreshToken}
                />
            ) : null}

            <TaskFilesSection />

            <TaskPullRequestsSection
                key={task.public_id}
                taskPublicId={task.public_id}
            />

            <TaskSheetReadonlyDetails task={task} />
        </div>
    );
}
