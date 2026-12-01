import { Link } from '@inertiajs/react';
import { ContainerDot } from '@/components/containers/container-dot';
import { cn } from '@/lib/utils';
import { show as showContainer } from '@/routes/containers';

type TAgentRunSummaryData = App.Actions.AgentRun.Data.AgentRunSummaryData;

export interface IAgentRunContainerProps {
    run: Pick<TAgentRunSummaryData, 'container_public_id' | 'container_name'>;
    /** Links to the project or sprint; off inside a row that is a link. */
    asLink?: boolean;
    className?: string;
}

/** The project or sprint a run's task is in, with its color dot. */
export function AgentRunContainer({
    run,
    asLink = false,
    className,
}: IAgentRunContainerProps) {
    if (run.container_public_id === null || run.container_name === null) {
        return null;
    }

    const content = (
        <>
            <ContainerDot
                publicId={run.container_public_id}
                className="size-2"
            />
            <span className="truncate">{run.container_name}</span>
        </>
    );
    const classes = cn(
        'inline-flex min-w-0 items-center gap-1.5 text-[13px] text-muted-foreground',
        className,
    );

    if (!asLink) {
        return <span className={classes}>{content}</span>;
    }

    return (
        <Link
            href={showContainer(run.container_public_id)}
            className={cn(
                classes,
                'rounded-sm hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
            )}
        >
            {content}
        </Link>
    );
}
