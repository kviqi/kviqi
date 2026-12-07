import { CircleAlert } from 'lucide-react';
import {
    ApprovalFileText,
    hasHiddenParts,
} from '@/components/inbox/approval-file-text';
import { HIDDEN_PARTS_WARNING } from '@/components/inbox/approval-proposed-file';
import { ApprovalTaskChanges } from '@/components/inbox/approval-task-changes';
import { ProposedSubtaskList } from '@/components/inbox/proposed-subtask-list';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { useProposedFileText } from '@/hooks/use-proposed-file-text';
import { approvalTaskTitle } from '@/lib/conversation-helpers';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';
import { ROUTINE_CHANGE_PROPOSALS } from '@/lib/routines';

export interface IApprovalConfirmDialogProps {
    approval: TAgentApprovalData;
    open: boolean;
    processing: boolean;
    onOpenChange(open: boolean): void;
    onConfirm(): void;
}

function confirmQuestion(approval: TAgentApprovalData): string {
    if (approval.kind === 'create_routine') {
        return 'Make this routine?';
    }

    if (approval.kind === 'outside_tool') {
        return `Call ${approval.outside_call?.tool ?? 'this tool'} on ${approval.outside_call?.connection ?? 'the service'}?`;
    }

    if (approval.kind === 'save_project_file') {
        return approval.file?.is_new_version
            ? `Save a new version of “${approval.file.name}”?`
            : `Save “${approval.file?.name ?? 'this file'}”?`;
    }

    if (approval.routine_change) {
        return `${ROUTINE_CHANGE_PROPOSALS[approval.routine_change.kind].verb} “${approval.routine_change.routine_name}”?`;
    }

    if (approval.kind === 'create_subtasks') {
        const count = approval.subtasks?.length ?? 0;

        return count === 1
            ? 'Create this subtask with the description shown?'
            : `Create these ${count} subtasks with the descriptions shown?`;
    }

    if (approval.kind === 'update_tasks') {
        const count = approval.task_changes?.length ?? 0;

        return count === 1
            ? `Change “${approval.task_changes?.[0]?.task_title ?? 'this task'}” as shown?`
            : `Change these ${count} tasks as shown?`;
    }

    if (approval.kind === 'add_task_comment') {
        return `Post this comment on “${approvalTaskTitle(approval)}”?`;
    }

    if (approval.kind === 'send_message') {
        return `Send this message to ${approval.recipient || 'them'}?`;
    }

    if (approval.kind === 'send_email') {
        return `Send this email to ${approval.recipient || 'them'}?`;
    }

    return `Move “${approvalTaskTitle(approval)}” to ${approval.to_status ?? 'the new status'}?`;
}

function confirmDescription(approval: TAgentApprovalData): string {
    if (approval.kind === 'outside_tool') {
        return "kviqi sends exactly what is shown, with the connection's login, then starts the agent again with the answer.";
    }

    if (approval.kind === 'save_project_file') {
        return `The agent saves exactly the text below, for you, in ${approval.file?.project_name ?? 'the project'}${approval.file?.is_new_version ? ' as its newest version' : ''}. Everyone who can see the project, and their agents, can read it.`;
    }

    if (approval.kind === 'create_routine') {
        return 'It is yours and runs as you, on its schedule, from now on. You can change, pause or delete it any time.';
    }

    if (approval.routine_change) {
        return ROUTINE_CHANGE_PROPOSALS[approval.routine_change.kind]
            .description;
    }

    if (approval.kind === 'create_subtasks') {
        return `They are added to “${approvalTaskTitle(approval)}”, created as you.`;
    }

    if (
        approval.kind === 'add_task_comment' ||
        approval.kind === 'send_message'
    ) {
        return 'The agent posts it exactly as shown in the approval.';
    }

    if (approval.kind === 'send_email') {
        return 'kviqi sends it exactly as shown in the approval, with replies going to you.';
    }

    return 'The change is made as you, exactly as shown in the approval.';
}

export function ApprovalConfirmDialog({
    approval,
    open,
    processing,
    onOpenChange,
    onConfirm,
}: IApprovalConfirmDialogProps) {
    const file = approval.file;
    const whole = useProposedFileText(
        approval.public_id,
        open && file !== null && file.truncated,
    );
    const fileText =
        file === null
            ? null
            : (whole.content ?? (file.truncated ? null : file.preview));

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{confirmQuestion(approval)}</DialogTitle>
                    <DialogDescription>
                        {confirmDescription(approval)}
                    </DialogDescription>
                </DialogHeader>
                {file !== null ? (
                    fileText === null ? (
                        <p className="text-sm text-muted-foreground">
                            {whole.failed
                                ? 'The whole file couldn’t load, so it can’t be approved here yet.'
                                : 'Loading the whole file…'}
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {hasHiddenParts(fileText) ? (
                                <Alert>
                                    <CircleAlert aria-hidden />
                                    <AlertDescription>
                                        {HIDDEN_PARTS_WARNING}
                                    </AlertDescription>
                                </Alert>
                            ) : null}
                            <ApprovalFileText
                                name={file.name}
                                text={fileText}
                            />
                        </div>
                    )
                ) : null}
                {approval.task_changes ? (
                    <div className="max-h-80 overflow-y-auto pr-1">
                        <ApprovalTaskChanges
                            taskChanges={approval.task_changes}
                        />
                    </div>
                ) : null}
                {approval.kind === 'create_subtasks' ? (
                    <ProposedSubtaskList
                        subtasks={approval.subtasks ?? []}
                        className="max-h-80 overflow-y-auto pr-1"
                    />
                ) : null}
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={processing}
                        onClick={() => onOpenChange(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        disabled={
                            processing || (file !== null && fileText === null)
                        }
                        onClick={onConfirm}
                    >
                        {processing ? <Spinner /> : null}
                        Approve
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
