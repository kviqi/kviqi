import { useState } from 'react';
import { TaskAgentStrip } from '@/components/agent-runs/task-agent-strip';
import { TaskAgentWaitingStrip } from '@/components/agent-runs/task-agent-waiting-strip';
import { changedTaskSheetFields } from '@/components/containers/build-task-update-payload';
import { TaskDetailHeader } from '@/components/containers/task-detail-header';
import { TaskSheetBody } from '@/components/containers/task-sheet-body';
import { TaskSheetChangedElsewhereNotice } from '@/components/containers/task-sheet-changed-elsewhere-notice';
import { TaskSheetFormDialogs } from '@/components/containers/task-sheet-form-dialogs';
import type { ITaskSheetFormProps } from '@/components/containers/task-sheet-form.types';
import { TaskSheetMoreMenu } from '@/components/containers/task-sheet-more-menu';
import { TaskSheetSaveBar } from '@/components/containers/task-sheet-save-bar';
import { TaskViewSwitchButton } from '@/components/containers/task-view-switch-button';
import { useAgentRuns } from '@/hooks/use-agent-runs';
import {
    ComposerDraftContext,
    useComposerDrafts,
} from '@/hooks/use-composer-drafts';
import { useTaskSheetCloseGuard } from '@/hooks/use-task-sheet-close-guard';
import { useTaskSheetFormState } from '@/hooks/use-task-sheet-form-state';
import { useTaskSheetStatuses } from '@/hooks/use-task-sheet-statuses';

/**
 * The task's header, its details with their save bar, and its conversation.
 * The sheet and the modal both show this; only their frame differs.
 */
export function TaskSheetForm(props: ITaskSheetFormProps) {
    const {
        task,
        container,
        isSaving,
        isMoving,
        isPromoting,
        isDeleting,
        onSave,
        onClose,
    } = props;
    const drafts = useComposerDrafts();
    const formState = useTaskSheetFormState(task, drafts.hasDraft);
    const { form, initialForm, isDirty, hasUnsavedWork } = formState;
    const statuses = useTaskSheetStatuses(task, container);
    const agentRuns = useAgentRuns(task.public_id);
    const closeGuard = useTaskSheetCloseGuard(
        hasUnsavedWork,
        onClose,
        props.onRegisterCloseRequest,
    );
    const [moveDialogOpen, setMoveDialogOpen] = useState(false);
    const [addToTodosOpen, setAddToTodosOpen] = useState(false);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const canSave = form.title.trim().length > 0;
    const changedFields = changedTaskSheetFields(initialForm, form);

    const save = (): void => onSave(form, initialForm);

    return (
        <ComposerDraftContext.Provider value={drafts.reportDraft}>
            <div className="@container/task flex min-h-0 flex-1 flex-col">
                <TaskDetailHeader
                    task={task}
                    container={container}
                    currentUser={props.currentUser}
                    form={form}
                    statuses={statuses}
                    onFieldChange={formState.setField}
                    actions={{
                        moreMenu: (
                            <TaskSheetMoreMenu
                                actions={{
                                    canMove: !task.is_subtask,
                                    showBacklogPromotionActions:
                                        props.showBacklogPromotionActions,
                                    isBusy:
                                        isSaving ||
                                        isMoving ||
                                        isPromoting ||
                                        isDeleting,
                                    isMoving,
                                    isPromoting,
                                    onAddToTodos: () => setAddToTodosOpen(true),
                                    onOpenMove: () => setMoveDialogOpen(true),
                                    onPromoteToSprint: props.onPromoteToSprint,
                                    onOpenDelete: () =>
                                        setDeleteDialogOpen(true),
                                }}
                            />
                        ),
                        viewSwitch: (
                            <TaskViewSwitchButton
                                hasUnsavedChanges={hasUnsavedWork}
                            />
                        ),
                    }}
                    agentStrip={
                        <>
                            <TaskAgentStrip
                                agentRuns={agentRuns}
                                isAgentWorking={task.is_agent_working}
                            />
                            <TaskAgentWaitingStrip agentRuns={agentRuns} />
                        </>
                    }
                    titleId={props.titleId}
                    descriptionId={props.descriptionId}
                    onClose={closeGuard.requestClose}
                />
                {formState.hasConflict && !isSaving ? (
                    <TaskSheetChangedElsewhereNotice
                        onDiscardEditsForLatest={
                            formState.discardEditsForLatestTask
                        }
                    />
                ) : null}
                <TaskSheetBody
                    task={task}
                    container={container}
                    form={form}
                    changedFields={changedFields}
                    subtasksRefreshToken={props.subtasksRefreshToken ?? 0}
                    onFieldChange={formState.setField}
                    onOpenSubtask={props.onOpenSubtask}
                    onSave={save}
                    saveBar={
                        isDirty ? (
                            <TaskSheetSaveBar
                                changedFields={changedFields}
                                isSaving={isSaving}
                                canSave={canSave}
                                onDiscard={formState.discardEditsForLatestTask}
                                onSave={save}
                            />
                        ) : null
                    }
                    agentRuns={agentRuns}
                    currentUserEmail={props.currentUser?.email ?? null}
                    isActive={
                        !props.isNestedOpen &&
                        !moveDialogOpen &&
                        !closeGuard.unsavedDialogOpen &&
                        !addToTodosOpen &&
                        !deleteDialogOpen
                    }
                />
            </div>

            <TaskSheetFormDialogs
                taskPublicId={task.public_id}
                taskTitle={task.title}
                isSubtask={task.is_subtask}
                formTitle={form.title}
                mainContainerPublicId={task.main_container.public_id}
                moveContainerOptions={props.moveContainerOptions}
                moveDialogOpen={moveDialogOpen}
                unsavedDialogOpen={closeGuard.unsavedDialogOpen}
                addToTodosOpen={addToTodosOpen}
                deleteDialogOpen={deleteDialogOpen}
                isSaving={isSaving}
                isMoving={isMoving}
                isDeleting={isDeleting}
                canSave={canSave && isDirty}
                onMoveDialogOpenChange={setMoveDialogOpen}
                onUnsavedDialogOpenChange={closeGuard.setUnsavedDialogOpen}
                onAddToTodosOpenChange={setAddToTodosOpen}
                onDeleteDialogOpenChange={setDeleteDialogOpen}
                onMove={props.onMove}
                onDelete={props.onDelete}
                onSave={() => {
                    closeGuard.setUnsavedDialogOpen(false);
                    save();
                }}
                onDiscard={() => {
                    closeGuard.setUnsavedDialogOpen(false);
                    onClose();
                }}
            />
        </ComposerDraftContext.Provider>
    );
}
