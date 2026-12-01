import { ExternalLink, GitPullRequest, X } from 'lucide-react';
import { PullRequestStatusBadges } from '@/components/pull-requests/pull-request-status-badges';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';
import { isPullRequestStatusStale } from '@/lib/pull-request-status';
import { cn } from '@/lib/utils';

export interface IPullRequestRowProps {
    pullRequest: TTaskPullRequestData;
    isDetaching: boolean;
    onDetach(pullRequest: TTaskPullRequestData): void;
}

export function PullRequestRow({
    pullRequest,
    isDetaching,
    onDetach,
}: IPullRequestRowProps) {
    const reference = `${pullRequest.owner}/${pullRequest.repo}#${pullRequest.number}`;
    // The server always sets last_synced_at when status_available is true.
    const lastSyncedAt = pullRequest.last_synced_at ?? '';
    const isStale =
        pullRequest.status_available && isPullRequestStatusStale(lastSyncedAt);

    return (
        <li className="flex items-start gap-2.5 rounded-[10px] border border-border px-3 py-2.5">
            <GitPullRequest
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <div className="min-w-0 flex-1 space-y-1.5">
                <a
                    href={pullRequest.url}
                    target="_blank"
                    rel="noreferrer noopener"
                    className="group flex min-w-0 items-baseline gap-2 rounded-[5px] text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <span className="truncate font-semibold group-hover:underline">
                        {pullRequest.title ?? 'Untitled pull request'}
                    </span>
                    <span className="shrink-0 text-muted-foreground">
                        #{pullRequest.number} · {pullRequest.owner}/
                        {pullRequest.repo}
                    </span>
                    <ExternalLink
                        className="size-3 shrink-0 self-center text-muted-foreground"
                        aria-hidden
                    />
                    <span className="sr-only">(opens in a new tab)</span>
                </a>
                <div className="flex flex-wrap items-center gap-1.5">
                    <span
                        className={cn(
                            'flex flex-wrap items-center gap-1.5',
                            isStale && 'opacity-60',
                        )}
                    >
                        <PullRequestStatusBadges pullRequest={pullRequest} />
                    </span>
                    {pullRequest.status_available ? (
                        <span className="text-[11.5px] text-muted-foreground">
                            Updated{' '}
                            <RelativeTime
                                value={lastSyncedAt}
                                className="text-[11.5px]"
                            />
                            {isStale ? ' · may be out of date' : null}
                        </span>
                    ) : null}
                    {pullRequest.attached_by_name ? (
                        <span className="text-[11.5px] text-muted-foreground">
                            Attached by {pullRequest.attached_by_name}
                        </span>
                    ) : null}
                </div>
            </div>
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
