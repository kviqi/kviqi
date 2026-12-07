import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type { TAgentApprovalData } from '@/lib/conversation-helpers';
import { approve, deny } from '@/routes/inbox/approvals';

export type TApprovalDecision = 'approve' | 'deny';

/** The edited tasks "Edit first" approves a `create_tasks` approval with. */
export type TApproveAgentActionData =
    App.Actions.AgentApproval.Data.ApproveAgentActionData;

export interface IApprovalDecisionCallbacks {
    onSuccess?(): void;
    onError?(errors: Record<string, string>): void;
}

export interface IUseApprovalDecision {
    /** The decision on its way, if any. */
    pending: TApprovalDecision | null;
    decide(
        decision: TApprovalDecision,
        data?: TApproveAgentActionData,
        callbacks?: IApprovalDecisionCallbacks,
    ): void;
}

/** The server's reason a decision was not saved, or a general one. */
function decisionErrorMessage(errors: Record<string, string>): string {
    return errors.approval ?? errors.tasks ?? 'Your decision was not saved';
}

/**
 * Approves or denies an approval. The server flashes the outcome as a toast;
 * a decision it refuses toasts its reason here.
 */
export function useApprovalDecision(
    approval: TAgentApprovalData,
): IUseApprovalDecision {
    const [pending, setPending] = useState<TApprovalDecision | null>(null);

    const decide = (
        decision: TApprovalDecision,
        data?: TApproveAgentActionData,
        callbacks?: IApprovalDecisionCallbacks,
    ): void => {
        const route = decision === 'approve' ? approve : deny;

        router.post(
            route.url({ approval: approval.public_id }),
            data ? { ...data } : {},
            {
                preserveScroll: true,
                // Keeps the page's state, such as a task list's selection, when deciding.
                preserveState: true,
                onStart: () => setPending(decision),
                onSuccess: () => callbacks?.onSuccess?.(),
                onError: (errors) => {
                    toast.error(decisionErrorMessage(errors));
                    callbacks?.onError?.(errors);
                },
                onFinish: () => setPending(null),
            },
        );
    };

    return { pending, decide };
}
