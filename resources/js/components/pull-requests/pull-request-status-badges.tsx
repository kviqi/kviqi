import { CircleCheck, CircleDot, CircleMinus, CircleX } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';
import {
    PULL_REQUEST_CHECK_STYLES,
    PULL_REQUEST_STATE_STYLES,
    isPullRequestStatusStale,
} from '@/lib/pull-request-status';
import { cn } from '@/lib/utils';

type TBadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

type TStatusBadge = {
    label: string;
    variant: TBadgeVariant;
    icon: LucideIcon;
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
        icon: PULL_REQUEST_CHECK_STYLES.success.icon,
    },
    failure: {
        label: 'Checks failing',
        variant: 'destructive',
        icon: PULL_REQUEST_CHECK_STYLES.failure.icon,
    },
    pending: {
        label: 'Checks running',
        variant: 'outline',
        icon: PULL_REQUEST_CHECK_STYLES.pending.icon,
    },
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

/** Open, draft, closed or merged, in that state's colour. */
export function PullRequestStateBadge({
    pullRequest,
}: IPullRequestStatusBadgesProps) {
    if (!pullRequest.status_available) {
        return <Badge variant="outline">Status unavailable</Badge>;
    }

    if (!pullRequest.state) {
        return null;
    }

    const { label, badge } = PULL_REQUEST_STATE_STYLES[pullRequest.state];

    return (
        <Badge variant="outline" className={badge}>
            {label}
        </Badge>
    );
}

/** Review and checks, each as an icon plus a text label. */
export function PullRequestStatusBadges({
    pullRequest,
}: IPullRequestStatusBadgesProps) {
    return (
        <>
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
/** The same verdict the code review agent gives: ready, not ready, or it can't tell. */
function greptileVerdictLook(
    verdict: TGreptileReviewData['verdict'],
): Pick<TStatusBadge, 'variant' | 'icon'> {
    if (verdict === 'approved') {
        return { variant: 'secondary', icon: CircleCheck };
    }

    if (verdict === 'changes_requested') {
        return { variant: 'destructive', icon: CircleX };
    }

    return { variant: 'outline', icon: CircleMinus };
}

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

            if (
                review.confidence_score !== null &&
                review.confidence_score < review.minimum_score
            ) {
                parts.push(`needs ${review.minimum_score}/5`);
            }

            if (review.findings_count !== null) {
                parts.push(pluralize(review.findings_count, 'finding'));
            }

            return {
                label: parts.join(' · '),
                ...greptileVerdictLook(review.verdict),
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
