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

interface IPullRequestStateStyle {
    label: string;
    icon: LucideIcon;
    /** The tile's border and background. */
    tile: string;
    /** The square behind the tile's icon. */
    iconTile: string;
    badge: string;
}

/** How each state looks, in the colours GitHub uses for them. */
export const PULL_REQUEST_STATE_STYLES: Record<
    App.Enums.PullRequestState,
    IPullRequestStateStyle
> = {
    open: {
        label: 'Open',
        icon: GitPullRequest,
        tile: 'border-emerald-600/30 bg-emerald-50/60 dark:border-emerald-400/30 dark:bg-emerald-500/8',
        iconTile: 'bg-emerald-600 text-white dark:bg-emerald-700',
        badge: 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
    },
    draft: {
        label: 'Draft',
        icon: GitPullRequestDraft,
        tile: 'border-border bg-muted/50',
        iconTile: 'bg-zinc-500 text-white dark:bg-zinc-600',
        badge: 'border-transparent bg-zinc-200 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200',
    },
    closed: {
        label: 'Closed',
        icon: GitPullRequestClosed,
        tile: 'border-red-600/30 bg-red-50/60 dark:border-red-400/30 dark:bg-red-500/8',
        iconTile: 'bg-red-600 text-white dark:bg-red-700',
        badge: 'border-transparent bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300',
    },
    merged: {
        label: 'Merged',
        icon: GitMerge,
        tile: 'border-violet-600/30 bg-violet-50/60 dark:border-violet-400/30 dark:bg-violet-500/8',
        iconTile: 'bg-violet-600 text-white dark:bg-violet-700',
        badge: 'border-transparent bg-violet-100 text-violet-800 dark:bg-violet-500/20 dark:text-violet-300',
    },
};

/** How a check looks in each state, on its own and in the summary of all of them. */
export const PULL_REQUEST_CHECK_STYLES: Record<
    App.Enums.PullRequestChecksState,
    { label: string; icon: LucideIcon; iconClassName: string }
> = {
    failure: {
        label: 'Failed',
        icon: CircleX,
        iconClassName: 'text-red-600 dark:text-red-400',
    },
    pending: {
        label: 'Running',
        icon: CircleDot,
        iconClassName: 'text-amber-600 dark:text-amber-400',
    },
    success: {
        label: 'Passed',
        icon: CircleCheck,
        iconClassName: 'text-emerald-600 dark:text-emerald-400',
    },
    none: {
        label: 'Skipped',
        icon: CircleMinus,
        iconClassName: 'text-muted-foreground',
    },
};

/** How old a pull request's stored status can be before it looks stale. */
const STALE_STATUS_AFTER_MS = 10 * 60 * 1000;

/**
 * Whether a pull request's status was last synced long enough ago that it
 * should be shown muted.
 */
export function isPullRequestStatusStale(lastSyncedAt: string): boolean {
    return (
        Date.now() - new Date(lastSyncedAt).getTime() > STALE_STATUS_AFTER_MS
    );
}
