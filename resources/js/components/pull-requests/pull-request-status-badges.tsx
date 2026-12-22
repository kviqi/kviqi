import {
    CircleCheck,
    CircleDot,
    CircleMinus,
    CircleX,
    GitMerge,
    GitPullRequest,
    GitPullRequestClosed,
    GitPullRequestDraft,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';
import { isPullRequestStatusStale } from '@/lib/pull-request-status';
import { cn } from '@/lib/utils';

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

type TGreptileReviewData =
    App.Actions.PullRequest.Data.TaskPullRequestGreptileReviewData;

/** Greptile's reason codes, such as `CREDITS_EXHAUSTED`, as plain words. */
function describeGreptileReason(reason: string | null): string | null {
    if (!reason) {
        return null;
    }

    if (reason === 'CREDITS_EXHAUSTED') {
        return 'credits used up';
    }

    return reason.toLowerCase().replaceAll('_', ' ');
}

function pluralize(count: number, noun: string): string {
    return `${count} ${noun}${count === 1 ? '' : 's'}`;
}

/** Turn Greptile's newest review into one badge. */
function greptileBadge(review: TGreptileReviewData): TStatusBadge {
    switch (review.status) {
        case 'reviewing':
            return {
                label: 'Greptile reviewing',
                variant: 'outline',
                icon: CircleDot,
            };
        case 'failed': {
            const reason = describeGreptileReason(review.failure_reason);

            return {
                label: reason
                    ? `Greptile failed: ${reason}`
                    : 'Greptile failed',
                variant: 'destructive',
                icon: CircleX,
            };
        }
        case 'skipped': {
            const reason = describeGreptileReason(review.skip_reason);

            return {
                label: reason
                    ? `Greptile skipped: ${reason}`
                    : 'Greptile skipped',
                variant: 'outline',
                icon: CircleMinus,
            };
        }
        case 'completed': {
            const parts = [
                review.confidence_score === null
                    ? 'Greptile reviewed'
                    : `Greptile ${review.confidence_score}/5`,
            ];

            if (review.findings_count !== null) {
                parts.push(pluralize(review.findings_count, 'finding'));
            }

            const isBlocking =
                (review.blocking_findings_count ?? 0) > 0 ||
                review.risk_level === 'high' ||
                review.risk_level === 'critical';

            return {
                label: parts.join(' · '),
                variant: isBlocking ? 'destructive' : 'secondary',
                icon: isBlocking ? CircleX : CircleCheck,
            };
        }
        default:
            return {
                label: 'No Greptile review',
                variant: 'outline',
                icon: CircleMinus,
            };
    }
}

export interface IGreptileReviewBadgeProps {
    review: TGreptileReviewData | null;
}

/**
 * Greptile's newest review of the pull request: its score and findings, or that it is running,
 * failed or was skipped. Shows nothing when the stack has no Greptile key.
 */
export function GreptileReviewBadge({ review }: IGreptileReviewBadgeProps) {
    if (!review) {
        return null;
    }

    const badge = greptileBadge(review);
    const blockingCount = review.blocking_findings_count ?? 0;
    // Greptile is read separately from GitHub, so its review has its own age.
    const isStale = isPullRequestStatusStale(review.synced_at);
    const details = [
        review.risk_level ? `Risk: ${review.risk_level}` : null,
        blockingCount > 0
            ? `${pluralize(blockingCount, 'blocking finding')} (P0 or P1)`
            : null,
        isStale ? 'May be out of date' : null,
    ].filter((detail): detail is string => detail !== null);

    return (
        <span
            title={details.length > 0 ? details.join(' · ') : undefined}
            className={cn(isStale && 'opacity-60')}
        >
            <StatusBadge badge={badge} />
        </span>
    );
}
