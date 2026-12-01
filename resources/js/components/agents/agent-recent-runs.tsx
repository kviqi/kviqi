import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { AgentRunListRow } from '@/components/agents/agent-run-list-row';
import { PageCard } from '@/components/page-card';
import { useNow } from '@/hooks/use-now';

type TAgentRunSummaryData = App.Actions.AgentRun.Data.AgentRunSummaryData;

/** How many runs show before "Show older runs". */
const SHOWN_RUNS = 6;

export interface IAgentRecentRunsProps {
    agentName: string;
    runs: TAgentRunSummaryData[];
}

/** "Recent runs": the tasks the agent picked up, newest first. */
export function AgentRecentRuns({ agentName, runs }: IAgentRecentRunsProps) {
    const now = useNow();
    const [showsAll, setShowsAll] = useState(false);
    const shownRuns = showsAll ? runs : runs.slice(0, SHOWN_RUNS);

    return (
        <PageCard
            title="Recent runs"
            note={`Tasks ${agentName} picked up`}
            className="px-2 pt-4 pb-2"
            headerClassName="px-2.5 pb-1.5"
        >
            {runs.length === 0 ? (
                <p className="px-2.5 py-3 text-sm text-muted-foreground">
                    No runs yet. Assign {agentName} to a task and its work shows
                    up here.
                </p>
            ) : (
                <ul>
                    {shownRuns.map((run) => (
                        <AgentRunListRow
                            key={run.public_id}
                            run={run}
                            now={now}
                        />
                    ))}
                </ul>
            )}
            {!showsAll && runs.length > SHOWN_RUNS ? (
                <button
                    type="button"
                    onClick={() => setShowsAll(true)}
                    className="flex min-h-11 items-center gap-2 rounded-[7px] px-2.5 text-[13.5px] text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-8.5"
                >
                    <ChevronDown
                        className="size-3"
                        strokeWidth={2.4}
                        aria-hidden
                    />
                    Show older runs
                </button>
            ) : null}
        </PageCard>
    );
}
