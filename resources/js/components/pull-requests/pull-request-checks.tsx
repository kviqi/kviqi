import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { PULL_REQUEST_CHECK_STYLES } from '@/lib/pull-request-status';
import { cn } from '@/lib/utils';

type TTaskPullRequestCheckData =
    App.Actions.PullRequest.Data.TaskPullRequestCheckData;

/** How many checks show before "Show all". Failing ones come first. */
const COLLAPSED_COUNT = 6;

const CHIP_CLASS_NAME = 'max-w-full shrink bg-background px-1.5 font-normal';

function PullRequestCheck({ check }: { check: TTaskPullRequestCheckData }) {
    const {
        label,
        icon: Icon,
        iconClassName,
    } = PULL_REQUEST_CHECK_STYLES[check.state];
    const content = (
        <>
            <Icon className={iconClassName} aria-hidden />
            <span className="truncate">{check.name}</span>
            <span className="sr-only">: {label}</span>
        </>
    );

    if (!check.url) {
        return (
            <Badge variant="outline" className={CHIP_CLASS_NAME} title={label}>
                {content}
            </Badge>
        );
    }

    return (
        <Badge variant="outline" className={CHIP_CLASS_NAME} asChild>
            <a
                href={check.url}
                target="_blank"
                rel="noreferrer noopener"
                title={label}
            >
                {content}
                <span className="sr-only">(opens in a new tab)</span>
            </a>
        </Badge>
    );
}

export interface IPullRequestChecksProps {
    checks: TTaskPullRequestCheckData[];
    /** Shown muted when the status is old. */
    isStale: boolean;
}

/** A pull request's CI jobs and other checks, each linking to its log. */
export function PullRequestChecks({
    checks,
    isStale,
}: IPullRequestChecksProps) {
    const [isExpanded, setIsExpanded] = useState(false);

    if (checks.length === 0) {
        return null;
    }

    const visibleChecks = isExpanded
        ? checks
        : checks.slice(0, COLLAPSED_COUNT);

    return (
        <ul
            aria-label="Checks"
            className={cn(
                'flex flex-wrap items-center gap-1.5',
                isStale && 'opacity-60',
            )}
        >
            {visibleChecks.map((check, index) => (
                <li key={`${check.name}-${index}`} className="flex max-w-full">
                    <PullRequestCheck check={check} />
                </li>
            ))}
            {checks.length > COLLAPSED_COUNT ? (
                <li>
                    <button
                        type="button"
                        aria-expanded={isExpanded}
                        onClick={() => setIsExpanded(!isExpanded)}
                        className="rounded-md px-1.5 py-0.5 text-xs text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {isExpanded
                            ? 'Show fewer'
                            : `Show all ${checks.length}`}
                    </button>
                </li>
            ) : null}
        </ul>
    );
}
