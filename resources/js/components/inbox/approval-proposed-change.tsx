import { ArrowRight, ListChecks, Mail, MessageCircle } from 'lucide-react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { MessageTaskLink } from '@/components/inbox/message-task-link';
import { ProposedSubtaskList } from '@/components/inbox/proposed-subtask-list';
import { approvalTaskTitle } from '@/lib/conversation-helpers';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

const BODY_LABELS: Partial<Record<App.Enums.AgentApprovalKind, string>> = {
    add_task_comment: 'Comment',
    send_message: 'Message',
    send_email: 'Email',
};

export interface IApprovalProposedChangeProps {
    approval: TAgentApprovalData;
}

/**
 * What an approval would do, for every kind but `create_tasks` and
 * `update_tasks` (`ApprovalTaskChanges`): the task or
 * person it is about, then the subtasks, the status change, or the text of
 * the comment, message or email (with its subject).
 */
export function ApprovalProposedChange({
    approval,
}: IApprovalProposedChangeProps) {
    return (
        <>
            {approval.kind === 'send_email' ? (
                <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <Mail className="size-3.5 shrink-0" aria-hidden />
                    To: {approval.recipient || 'Unknown'}
                </p>
            ) : approval.kind === 'send_message' ? (
                <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <MessageCircle className="size-3.5 shrink-0" aria-hidden />
                    To: {approval.recipient || 'Unknown'}
                </p>
            ) : approval.task ? (
                <MessageTaskLink task={approval.task} label="Task" />
            ) : (
                <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <ListChecks className="size-3.5 shrink-0" aria-hidden />
                    Task: {approvalTaskTitle(approval)}
                </p>
            )}

            {approval.kind === 'create_subtasks' ? (
                <ProposedSubtasks approval={approval} />
            ) : null}

            {approval.kind === 'change_task_status' ? (
                <p className="flex flex-wrap items-center gap-1.5 text-sm text-foreground">
                    <span className="text-muted-foreground">Status:</span>
                    <span>{approval.from_status ?? 'Unknown'}</span>
                    <ArrowRight
                        className="size-3.5 text-muted-foreground"
                        aria-label="to"
                        role="img"
                    />
                    <span className="font-medium">
                        {approval.to_status ?? 'Unknown'}
                    </span>
                </p>
            ) : null}

            {approval.kind === 'send_email' ? (
                <p className="text-sm text-foreground">
                    <span className="text-muted-foreground">Subject: </span>
                    <span className="font-medium">
                        {approval.email_subject || 'No subject'}
                    </span>
                </p>
            ) : null}

            {approval.kind === 'add_task_comment' ||
            approval.kind === 'send_message' ||
            approval.kind === 'send_email' ? (
                <div className="space-y-1.5">
                    <p className="text-xs font-medium text-muted-foreground">
                        {BODY_LABELS[approval.kind]}
                    </p>
                    <TaskDescriptionView
                        value={approval.body ?? ''}
                        emptyText="No text."
                        className="rounded-lg bg-muted/60 px-3 py-2"
                    />
                </div>
            ) : null}
        </>
    );
}

function ProposedSubtasks({ approval }: IApprovalProposedChangeProps) {
    const subtasks = approval.subtasks ?? [];

    return (
        <div className="space-y-2">
            <p className="text-xs font-medium text-muted-foreground">
                {subtasks.length === 1
                    ? 'New subtask'
                    : `${subtasks.length} new subtasks`}
            </p>
            <ProposedSubtaskList subtasks={subtasks} />
        </div>
    );
}
