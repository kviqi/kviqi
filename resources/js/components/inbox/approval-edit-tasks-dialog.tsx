import { useState } from 'react';
import type { FormEvent } from 'react';
import { ApprovalEditTaskRow } from '@/components/inbox/approval-edit-task-row';
import type { IEditableProposedTask } from '@/components/inbox/approval-edit-task-row';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { IApprovalDecisionCallbacks } from '@/hooks/use-approval-decision';
import { approvalContainerName } from '@/lib/conversation-helpers';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

type TProposedSubtaskData = App.Actions.AgentApproval.Data.ProposedSubtaskData;

export interface IApprovalEditTasksDialogProps {
    approval: TAgentApprovalData;
    proposerName: string;
    isSaving: boolean;
    onSubmit(
        tasks: TProposedSubtaskData[],
        callbacks: IApprovalDecisionCallbacks,
    ): void;
    onClose(): void;
}

/**
 * "Edit first": the proposed tasks as editable rows. Unticked rows are
 * skipped; the ticked ones are created, as you edited them, when you approve.
 */
export function ApprovalEditTasksDialog({
    approval,
    proposerName,
    isSaving,
    onSubmit,
    onClose,
}: IApprovalEditTasksDialogProps) {
    const [rows, setRows] = useState<IEditableProposedTask[]>(() =>
        (approval.tasks ?? []).map((task) => ({
            isSelected: true,
            title: task.title,
            description: task.description ?? '',
        })),
    );
    const [submittedIndexes, setSubmittedIndexes] = useState<number[]>([]);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const selected = rows.filter((row) => row.isSelected);

    const updateRow = (
        rowIndex: number,
        changes: Partial<IEditableProposedTask>,
    ) =>
        setRows((current) =>
            current.map((row, index) =>
                index === rowIndex ? { ...row, ...changes } : row,
            ),
        );

    /** The server's error for a row, by its place in the list sent. */
    const rowError = (rowIndex: number, field: 'title' | 'description') => {
        const sentIndex = submittedIndexes.indexOf(rowIndex);

        return sentIndex === -1
            ? undefined
            : errors[`tasks.${sentIndex}.${field}`];
    };

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        setSubmittedIndexes(
            rows.flatMap((row, index) => (row.isSelected ? [index] : [])),
        );
        onSubmit(
            selected.map((row) => ({
                title: row.title.trim(),
                description: row.description.trim() || null,
            })),
            { onSuccess: onClose, onError: setErrors },
        );
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !isSaving && onClose()}>
            <DialogContent
                className="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-xl"
                // The dialog sits inside a message, and React bubbles portal events: keep a
                // long press or right-click in a field from opening the message menu.
                onTouchStart={(event) => event.stopPropagation()}
                onContextMenu={(event) => event.stopPropagation()}
            >
                <form onSubmit={submit} className="flex max-h-[85vh] flex-col">
                    <DialogHeader className="px-5 pt-5 pb-3">
                        <DialogTitle>
                            {rows.length === 1
                                ? '1 task'
                                : `${rows.length} tasks`}{' '}
                            for {approvalContainerName(approval)}
                        </DialogTitle>
                        <DialogDescription>
                            Proposed by {proposerName}. Nothing is created until
                            you click Create.
                        </DialogDescription>
                    </DialogHeader>
                    <ul className="min-h-0 flex-1 space-y-2.5 overflow-y-auto px-5 pb-1">
                        {rows.map((row, index) => (
                            <ApprovalEditTaskRow
                                // Rows are never added, removed or reordered.
                                key={index}
                                task={row}
                                titleError={rowError(index, 'title')}
                                descriptionError={rowError(
                                    index,
                                    'description',
                                )}
                                onChange={(changes) =>
                                    updateRow(index, changes)
                                }
                            />
                        ))}
                    </ul>
                    <InputError
                        message={errors.tasks ?? errors.approval}
                        className="px-5 pt-3"
                    />
                    <DialogFooter
                        bleed={false}
                        className="mt-4 items-center px-5 py-4"
                    >
                        <span
                            className="text-sm text-muted-foreground sm:mr-auto"
                            aria-live="polite"
                        >
                            {selected.length} of {rows.length} selected
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={isSaving}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={isSaving || selected.length === 0}
                        >
                            {isSaving ? <Spinner /> : null}
                            {selected.length === 1
                                ? 'Create 1 task'
                                : `Create ${selected.length} tasks`}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
