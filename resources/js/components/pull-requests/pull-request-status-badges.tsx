import {
    CircleCheck,
    CircleDot,
    CircleX,
    GitMerge,
    GitPullRequest,
    GitPullRequestClosed,
    GitPullRequestDraft,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';

type TBadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

type TStatusBadge = {
    label: string;
    variant: TBadgeVariant;
    icon: LucideIcon;
};

const STATE_BADGES: Record<App.Enums.PullRequestState, TStatusBadge> = {
    open: { label: 'Open', variant: 'default', icon: GitPullRequest },
    draft: { label: 'Draft', variant: 'outline', icon: GitPullRequestDraft },
    closed: {
        label: 'Closed',
        variant: 'destructive',
        icon: GitPullRequestClosed,
    },
    merged: { label: 'Merged', variant: 'secondary', icon: GitMerge },
};

const REVIEW_BADGES: Record<
    App.Enums.PullRequestReviewDecision,
    TStatusBadge | null
> = {
    approved: { label: 'Approved', variant: 'secondary', icon: CircleCheck },
    changes_requested: {
        label: 'Changes requested',
        variant: 'destructive',
        icon: CircleX,
    },
    review_required: {
        label: 'Review required',
        variant: 'outline',
        icon: CircleDot,
    },
    none: null,
};

const CHECKS_BADGES: Record<
    App.Enums.PullRequestChecksState,
    TStatusBadge | null
> = {
    success: {
        label: 'Checks passed',
        variant: 'secondary',
        icon: CircleCheck,
    },
    failure: { label: 'Checks failing', variant: 'destructive', icon: CircleX },
    pending: { label: 'Checks running', variant: 'outline', icon: CircleDot },
    none: null,
};

function StatusBadge({ badge }: { badge: TStatusBadge | null }) {
    if (!badge) {
        return null;
    }

    return (
        <Badge variant={badge.variant}>
            <badge.icon aria-hidden />
            {badge.label}
        </Badge>
    );
}

export interface IPullRequestStatusBadgesProps {
    pullRequest: TTaskPullRequestData;
}

/**
 * State, review and checks, each as an icon plus a text label.
 */
export function PullRequestStatusBadges({
    pullRequest,
}: IPullRequestStatusBadgesProps) {
    if (!pullRequest.status_available) {
        return <Badge variant="outline">Status unavailable</Badge>;
    }

    return (
        <>
            <StatusBadge
                badge={
                    pullRequest.state ? STATE_BADGES[pullRequest.state] : null
                }
            />
            <StatusBadge
                badge={
                    pullRequest.review_decision
                        ? REVIEW_BADGES[pullRequest.review_decision]
                        : null
                }
            />
            <StatusBadge
                badge={
                    pullRequest.checks_state
                        ? CHECKS_BADGES[pullRequest.checks_state]
                        : null
                }
            />
        </>
    );
}
