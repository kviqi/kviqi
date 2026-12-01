import { Link } from '@inertiajs/react';
import { STATUS_DISPLAY } from '@/components/inbox/approval-status';
import type { TDecidedStatus } from '@/components/inbox/approval-status';
import { ApprovalTasksActions } from '@/components/inbox/approval-tasks-actions';
import { ApprovalWaitingNote } from '@/components/inbox/approval-waiting-note';
import { CreatedTaskList } from '@/components/inbox/created-task-list';
import { ProposedTaskList } from '@/components/inbox/proposed-task-list';
import { RelativeTime } from '@/components/relative-time';
import { approvalContainerName } from '@/lib/conversation-helpers';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';
import { show as showContainer } from '@/routes/containers';

/** The colors of the pill in the header once the proposal is decided. */
const STATUS_PILL_CLASSES: Record<TDecidedStatus, string> = {
    approved: 'bg-messages-done-surface text-messages-done',
    denied: 'bg-muted text-muted-foreground',
    failed: 'bg-destructive/10 text-destructive-foreground',
    expired: 'bg-muted text-muted-foreground',
};

/** The line in the footer once the proposal is decided. */
const OUTCOME_LABELS: Record<TDecidedStatus, string> = {
    approved: 'Approved',
    denied: 'Denied',
    failed: 'Approved, but it failed',
    expired: 'Expired before anyone decided',
};

export interface IApprovalTasksCardProps {
    approval: TAgentApprovalData;
    /** Who proposed the tasks, usually the agent that wrote the message. */
    proposerName: string;
    /** Who started the run; only they can decide, and others are told so. */
    requesterName: string | null;
}

/**
 * A `create_tasks` proposal: the container and the proposed tasks, with
 * "Create tasks" and "Edit first" while it waits. Once decided it shows how
 * and when, why it failed when it did, and after approving, links to the
 * tasks it made.
 */
export function ApprovalTasksCard({
    approval,
    proposerName,
    requesterName,
}: IApprovalTasksCardProps) {
    const proposed = approval.tasks ?? [];
    const created = approval.created_tasks ?? [];
    const count = proposed.length;
    const decided = approval.status === 'pending' ? null : approval.status;
    const StatusIcon = decided ? STATUS_DISPLAY[decided].icon : null;

    return (
        <section
            aria-label="Proposed tasks"
            className="overflow-hidden rounded-xl border border-border bg-card"
        >
            <header className="flex flex-wrap items-center gap-2 border-b border-border bg-muted/60 px-3.5 py-2.5">
                <h3 className="min-w-0 text-sm font-semibold text-foreground">
                    {count === 1 ? '1 task' : `${count} tasks`} proposed for{' '}
                    {approval.container ? (
                        <Link
                            href={showContainer(approval.container.public_id)}
                            className="rounded-sm text-primary underline-offset-2 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        >
                            {approval.container.name}
                        </Link>
                    ) : (
                        approvalContainerName(approval)
                    )}
                </h3>
                {decided && StatusIcon ? (
                    <span
                        className={cn(
                            'ml-auto inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
                            STATUS_PILL_CLASSES[decided],
                        )}
                    >
                        <StatusIcon className="size-3.5" aria-hidden />
                        {decided === 'approved'
                            ? `Created ${created.length}`
                            : STATUS_DISPLAY[decided].label}
                    </span>
                ) : null}
            </header>

            {decided === 'approved' && created.length > 0 ? (
                <CreatedTaskList tasks={created} />
            ) : (
                <ProposedTaskList tasks={proposed} isMuted={decided !== null} />
            )}

            <footer className="border-t border-border px-3.5 py-2.5">
                {decided === null && !approval.can_decide ? (
                    <ApprovalWaitingNote
                        approval={approval}
                        requesterName={requesterName}
                    />
                ) : decided === null ? (
                    <ApprovalTasksActions
                        approval={approval}
                        proposerName={proposerName}
                    />
                ) : (
                    <div className="space-y-1 text-xs text-muted-foreground">
                        <p>
                            {OUTCOME_LABELS[decided]}
                            {approval.decided_at !== null &&
                            decided !== 'expired' ? (
                                <>
                                    {' · '}
                                    <RelativeTime
                                        value={approval.decided_at}
                                        format="clock"
                                    />
                                </>
                            ) : null}
                        </p>
                        {decided === 'failed' && approval.result_message ? (
                            <p className="text-destructive-foreground">
                                {approval.result_message}
                            </p>
                        ) : null}
                    </div>
                )}
            </footer>
        </section>
    );
}
