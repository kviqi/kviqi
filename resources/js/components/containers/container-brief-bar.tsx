import { History, Sparkles } from 'lucide-react';
import { briefHasDetails } from '@/components/containers/container-brief-body';
import { Spinner } from '@/components/ui/spinner';
import { useNow } from '@/hooks/use-now';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { cn } from '@/lib/utils';

type TContainerBriefState =
    App.Actions.ContainerBrief.Data.ContainerBriefStateData;

export interface IContainerBriefBarProps {
    brief: TContainerBriefState;
    expanded: boolean;
    onExpandedChange(expanded: boolean): void;
    onShowHistory(): void;
    onRun(): void;
}

const ACTION_CLASS_NAME =
    'shrink-0 rounded-md px-1.5 py-0.5 text-[13px] font-semibold outline-none transition-colors focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50';

/** The status brief on one line: its focus, when it ran, and its actions. */
export function ContainerBriefBar({
    brief,
    expanded,
    onExpandedChange,
    onShowHistory,
    onRun,
}: IContainerBriefBarProps) {
    const now = useNow();
    const latest = brief.latest;
    const isGenerating = brief.pending !== null;
    const isFailed = !isGenerating && latest?.status === 'failed';
    const canRead =
        !isGenerating &&
        latest?.status === 'completed' &&
        (briefHasDetails(latest) || latest.focus !== null);
    const ranAt = latest ? (latest.ran_at ?? latest.created_at) : null;

    return (
        <div className="flex min-w-0 items-center gap-2.5">
            <Sparkles
                aria-hidden
                className="size-4 shrink-0 fill-primary text-primary"
            />
            <span className="shrink-0 font-semibold text-foreground">
                Status brief
            </span>
            <span
                className={cn(
                    'min-w-0 flex-1 truncate',
                    isFailed ? 'text-destructive' : 'text-foreground/75',
                )}
                aria-live="polite"
            >
                {summaryText(brief, isGenerating, isFailed)}
            </span>
            {ranAt && !isGenerating && now ? (
                <time
                    dateTime={ranAt}
                    className="hidden shrink-0 text-[13px] text-muted-foreground sm:inline"
                >
                    {formatRelativeTime(ranAt, now)}
                </time>
            ) : null}
            {canRead ? (
                <button
                    type="button"
                    aria-expanded={expanded}
                    onClick={() => onExpandedChange(!expanded)}
                    className={cn(
                        ACTION_CLASS_NAME,
                        'text-primary hover:bg-primary/10',
                    )}
                >
                    {expanded ? 'Hide' : 'Read'}
                </button>
            ) : null}
            {(brief.history ?? []).length > 0 ? (
                <button
                    type="button"
                    onClick={onShowHistory}
                    className={cn(
                        ACTION_CLASS_NAME,
                        'inline-flex items-center text-muted-foreground hover:bg-primary/10 hover:text-foreground',
                    )}
                >
                    <History className="size-3.5 sm:hidden" aria-hidden />
                    <span className="sr-only sm:not-sr-only">History</span>
                </button>
            ) : null}
            {brief.can_run ? (
                <button
                    type="button"
                    onClick={onRun}
                    disabled={isGenerating}
                    className={cn(
                        ACTION_CLASS_NAME,
                        'inline-flex items-center gap-1.5 text-muted-foreground hover:bg-primary/10 hover:text-foreground',
                    )}
                >
                    {isGenerating ? <Spinner className="size-3.5" /> : null}
                    {isGenerating ? 'Running' : latest ? 'Run again' : 'Run'}
                </button>
            ) : null}
        </div>
    );
}

function summaryText(
    brief: TContainerBriefState,
    isGenerating: boolean,
    isFailed: boolean,
): string {
    if (isGenerating) {
        return 'Writing the status brief…';
    }

    if (isFailed) {
        return brief.latest?.error_message ?? 'The status brief failed.';
    }

    if (brief.latest?.status === 'completed') {
        return brief.latest.focus ?? 'Ready to read.';
    }

    return 'A one-click overview of every task here.';
}
