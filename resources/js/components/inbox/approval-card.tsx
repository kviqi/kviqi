import { ApprovalDecision } from '@/components/inbox/approval-decision';
import { ApprovalOutsideCall } from '@/components/inbox/approval-outside-call';
import { ApprovalProposedChange } from '@/components/inbox/approval-proposed-change';
import { ApprovalProposedFile } from '@/components/inbox/approval-proposed-file';
import { ApprovalProposedRoutine } from '@/components/inbox/approval-proposed-routine';
import { ApprovalRoutineChange } from '@/components/inbox/approval-routine-change';
import { ApprovalStatus } from '@/components/inbox/approval-status';
import { ApprovalTaskChanges } from '@/components/inbox/approval-task-changes';
import { ApprovalTasksCard } from '@/components/inbox/approval-tasks-card';
import { ApprovalWaitingNote } from '@/components/inbox/approval-waiting-note';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

export interface IApprovalCardProps {
    approval: TAgentApprovalData;
    summary: string;
    /** Who proposed the change, usually the agent that wrote the message. */
    proposerName: string;
}

/**
 * What an agent proposes to change, and your decision on it. This is the
 * main content of an approval message; its body is a short plain summary.
 */
export function ApprovalCard({
    approval,
    summary,
    proposerName,
}: IApprovalCardProps) {
    const requesterName = approval.requester_name;

    if (approval.kind === 'create_tasks') {
        return (
            <ApprovalTasksCard
                approval={approval}
                proposerName={proposerName}
                requesterName={requesterName}
            />
        );
    }

    return (
        <section
            aria-label="Approval"
            className="space-y-3 rounded-xl border border-border bg-card px-3 py-3"
        >
            {summary.trim() !== '' ? (
                <p className="text-xs text-muted-foreground">{summary}</p>
            ) : null}

            {approval.task_changes ? (
                <ApprovalTaskChanges
                    taskChanges={approval.task_changes}
                    isPending={approval.status === 'pending'}
                />
            ) : approval.routine ? (
                <ApprovalProposedRoutine
                    routine={approval.routine}
                    isPending={approval.status === 'pending'}
                />
            ) : approval.routine_change ? (
                <ApprovalRoutineChange change={approval.routine_change} />
            ) : approval.file ? (
                <ApprovalProposedFile
                    approvalPublicId={approval.public_id}
                    file={approval.file}
                />
            ) : approval.outside_call ? (
                <ApprovalOutsideCall
                    call={approval.outside_call}
                    result={approval.result_message}
                />
            ) : approval.private_note ? (
                <p className="text-sm">{approval.private_note}</p>
            ) : (
                <ApprovalProposedChange approval={approval} />
            )}

            {approval.status === 'pending' && !approval.can_decide ? (
                <ApprovalWaitingNote
                    approval={approval}
                    requesterName={requesterName}
                />
            ) : approval.status === 'pending' ? (
                <ApprovalDecision approval={approval} />
            ) : (
                <ApprovalStatus
                    status={approval.status}
                    resultMessage={approval.result_message}
                />
            )}
        </section>
    );
}
