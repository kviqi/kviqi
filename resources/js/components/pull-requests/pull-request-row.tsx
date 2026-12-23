import { usePage } from '@inertiajs/react';
import { ExternalLink, GitPullRequest, RotateCw, X } from 'lucide-react';
import { PullRequestChecks } from '@/components/pull-requests/pull-request-checks';
import {
    GreptileReviewBadge,
    PullRequestStateBadge,
    PullRequestStatusBadges,
} from '@/components/pull-requests/pull-request-status-badges';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';
import { isGuest } from '@/lib/can-manage-stack';
import {
    PULL_REQUEST_STATE_STYLES,
    isPullRequestStatusStale,
} from '@/lib/pull-request-status';
import { cn } from '@/lib/utils';

export interface IPullRequestRowProps {
    pullRequest: TTaskPullRequestData;
    isDetaching: boolean;
    isRequestingReview: boolean;
    onDetach(pullRequest: TTaskPullRequestData): void;
    onRequestReview(pullRequest: TTaskPullRequestData): void;
}

export function PullRequestRow({
    pullRequest,
    isDetaching,
    isRequestingReview,
    onDetach,
    onRequestReview,
}: IPullRequestRowProps) {
    const { auth } = usePage().props;
    const reference = `${pullRequest.owner}/${pullRequest.repo}#${pullRequest.number}`;
    // Guests can't spend the stack's Greptile credits.
    const canRequestReview =
        pullRequest.greptile_available && !isGuest(auth.user);
    // The server always sets last_synced_at when status_available is true.
    const lastSyncedAt = pullRequest.last_synced_at ?? '';
    const isStale =
        pullRequest.status_available && isPullRequestStatusStale(lastSyncedAt);
    const greptileReview = pullRequest.greptile_review;
    // Greptile's time stands in when the stack has no GitHub status.
    const updatedAt = pullRequest.status_available
        ? lastSyncedAt
        : greptileReview?.synced_at;
    const isUpdatedAtStale = !!updatedAt && isPullRequestStatusStale(updatedAt);
    // GitHub can stay fresh while Greptile stops answering, so say that too.
    const isOnlyGreptileStale =
        !isUpdatedAtStale &&
        !!greptileReview &&
        isPullRequestStatusStale(greptileReview.synced_at);
    const staleNote = isUpdatedAtStale
        ? ' · may be out of date'
        : isOnlyGreptileStale
          ? ' · Greptile review may be out of date'
          : null;
    const stateStyle = pullRequest.state
        ? PULL_REQUEST_STATE_STYLES[pullRequest.state]
        : null;
    const StateIcon = stateStyle?.icon ?? GitPullRequest;

    return (
        <li
            className={cn(
                'flex items-start gap-3 rounded-[10px] border p-3 shadow-xs',
                stateStyle?.tile ?? 'border-border bg-muted/50',
            )}
        >
            <span
                className={cn(
                    'flex size-9 shrink-0 items-center justify-center rounded-[9px]',
                    stateStyle?.iconTile ?? 'bg-muted text-muted-foreground',
                )}
                aria-hidden
            >
                <StateIcon className="size-[18px]" />
            </span>
            <div className="min-w-0 flex-1 space-y-2">
                <div>
                    <a
                        href={pullRequest.url}
                        target="_blank"
                        rel="noreferrer noopener"
                        className="group flex min-w-0 items-start gap-1.5 rounded-[5px] text-[15px] leading-snug text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span className="line-clamp-2 font-semibold wrap-anywhere group-hover:underline">
                            {pullRequest.title ?? 'Untitled pull request'}
                        </span>
                        <ExternalLink
                            className="mt-1 size-3 shrink-0 text-muted-foreground"
                            aria-hidden
                        />
                        <span className="sr-only">(opens in a new tab)</span>
                    </a>
                    <p className="text-[12.5px] wrap-anywhere text-muted-foreground">
                        #{pullRequest.number} · {pullRequest.owner}/
                        {pullRequest.repo}
                        {pullRequest.attached_by_name
                            ? ` · Attached by ${pullRequest.attached_by_name}`
                            : null}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                    <PullRequestStateBadge pullRequest={pullRequest} />
                    <span
                        className={cn(
                            'flex flex-wrap items-center gap-1.5 empty:hidden',
                            isStale && 'opacity-60',
                        )}
                    >
                        <PullRequestStatusBadges pullRequest={pullRequest} />
                    </span>
                    <GreptileReviewBadge review={greptileReview} />
                </div>
                <PullRequestChecks
                    checks={pullRequest.checks}
                    isStale={isStale}
                />
                {updatedAt ? (
                    <p className="text-[11.5px] text-muted-foreground">
                        Updated{' '}
                        <RelativeTime
                            value={updatedAt}
                            className="text-[11.5px]"
                        />
                        {staleNote}
                    </p>
                ) : null}
            </div>
            {canRequestReview ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={() => onRequestReview(pullRequest)}
                    disabled={isRequestingReview}
                    className="-my-1 size-7 shrink-0 text-muted-foreground"
                    aria-label={`Ask Greptile to review ${reference}`}
                    title="Ask Greptile to review"
                >
                    <RotateCw
                        className={cn(
                            'size-3.5',
                            isRequestingReview && 'animate-spin',
                        )}
                    />
                </Button>
            ) : null}
            <Button
                type="button"
                variant="ghost"
                size="icon"
                onClick={() => onDetach(pullRequest)}
                disabled={isDetaching}
                className="-my-1 size-7 shrink-0 text-muted-foreground"
                aria-label={`Detach ${reference}`}
            >
                <X className="size-3.5" />
            </Button>
        </li>
    );
}
