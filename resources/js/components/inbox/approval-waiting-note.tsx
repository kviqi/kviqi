import { RelativeTime } from '@/components/relative-time';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';

export interface IApprovalWaitingNoteProps {
    approval: TAgentApprovalData;
    /** The person who started the run, the only one who decides it. */
    requesterName: string | null;
}

/** In place of the buttons, for everyone but the person who decides. */
export function ApprovalWaitingNote({
    approval,
    requesterName,
}: IApprovalWaitingNoteProps) {
    return (
        <p className="text-xs text-muted-foreground">
            Only {requesterName ?? 'the person who asked'} can approve · Expires{' '}
            <RelativeTime value={approval.expires_at} />
        </p>
    );
}
