import { Check, X } from 'lucide-react';
import { useState } from 'react';
import { ApprovalConfirmDialog } from '@/components/inbox/approval-confirm-dialog';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useApprovalDecision } from '@/hooks/use-approval-decision';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

export interface IApprovalDecisionProps {
    approval: TAgentApprovalData;
}

/**
 * Approve and Deny for a pending approval. The server flashes the outcome as a toast.
 */
export function ApprovalDecision({ approval }: IApprovalDecisionProps) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const { pending, decide } = useApprovalDecision(approval);
    const approveAsShown = (): void =>
        decide('approve', undefined, {
            onSuccess: () => setConfirmOpen(false),
        });

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                size="sm"
                className="min-h-9"
                disabled={pending !== null}
                onClick={() => setConfirmOpen(true)}
            >
                <Check aria-hidden />
                Approve
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                className="min-h-9"
                disabled={pending !== null}
                onClick={() => decide('deny')}
            >
                {pending === 'deny' ? <Spinner /> : <X aria-hidden />}
                Deny
            </Button>
            <span className="text-xs text-muted-foreground">
                Expires <RelativeTime value={approval.expires_at} />
            </span>
            <ApprovalConfirmDialog
                approval={approval}
                open={confirmOpen}
                processing={pending === 'approve'}
                onOpenChange={setConfirmOpen}
                onConfirm={approveAsShown}
            />
        </div>
    );
}
