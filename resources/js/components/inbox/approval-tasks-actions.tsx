import { Pencil, X } from 'lucide-react';
import { useState } from 'react';
import { ApprovalEditTasksDialog } from '@/components/inbox/approval-edit-tasks-dialog';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useApprovalDecision } from '@/hooks/use-approval-decision';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

export interface IApprovalTasksActionsProps {
    approval: TAgentApprovalData;
    proposerName: string;
}

/**
 * "Create tasks" approves the proposal as shown, "Edit first" opens it in a
 * dialog to change and untick tasks, and "Deny" turns it down.
 */
export function ApprovalTasksActions({
    approval,
    proposerName,
}: IApprovalTasksActionsProps) {
    const { pending, decide } = useApprovalDecision(approval);
    const [isEditing, setIsEditing] = useState(false);
    const count = approval.tasks?.length ?? 0;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                size="sm"
                className="min-h-9"
                disabled={pending !== null}
                onClick={() => decide('approve')}
            >
                {pending === 'approve' && !isEditing ? <Spinner /> : null}
                {count === 1 ? 'Create task' : 'Create tasks'}
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                className="min-h-9"
                disabled={pending !== null}
                onClick={() => setIsEditing(true)}
            >
                <Pencil aria-hidden />
                Edit first
            </Button>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                className="min-h-9"
                disabled={pending !== null}
                onClick={() => decide('deny')}
            >
                {pending === 'deny' ? <Spinner /> : <X aria-hidden />}
                Deny
            </Button>
            <span className="text-xs text-muted-foreground sm:ml-auto">
                Expires <RelativeTime value={approval.expires_at} />
            </span>
            {isEditing ? (
                <ApprovalEditTasksDialog
                    approval={approval}
                    proposerName={proposerName}
                    isSaving={pending === 'approve'}
                    onSubmit={(tasks, callbacks) =>
                        decide('approve', { tasks }, callbacks)
                    }
                    onClose={() => setIsEditing(false)}
                />
            ) : null}
        </div>
    );
}
