import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { AgentCard } from '@/components/agents/agent-card';
import { AgentFormDialog } from '@/components/agents/agent-form-dialog';
import { AgentsEmptyState } from '@/components/agents/agents-empty-state';
import { RuntimePairingHint } from '@/components/agents/runtime-pairing-hint';
import { RuntimeRiskNotice } from '@/components/agents/runtime-risk-notice';
import { Button } from '@/components/ui/button';
import { useAgentFormDialog } from '@/hooks/use-agent-form-dialog';
import { usePollWhile } from '@/hooks/use-poll-while';
import type { TAgentData } from '@/lib/agent-kinds';
import { agentListRank } from '@/lib/agent-summary';
import { reloadRuntimes } from '@/lib/reload-runtimes';
import { index as agentsIndex } from '@/routes/agents';
import { index as runtimesIndex } from '@/routes/runtimes';

export interface IAgentsPageProps {
    agents: TAgentData[];
    runtimes: App.Actions.AgentRuntime.Data.AgentRuntimeData[];
    personality_presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
}

function overviewDescription(agents: TAgentData[]): string {
    const workingCount = agents.filter((agent) => agent.is_working).length;

    if (workingCount > 0) {
        return `${workingCount} working right now. Open one to see what it is on.`;
    }

    return 'Workers that pick up tasks in this workspace. Open one to see what it did.';
}

/** The Agents overview: a card per agent, or how to make the first one. */
export default function Agents({
    agents,
    runtimes,
    personality_presets: personalityPresets,
}: IAgentsPageProps) {
    const canCreate = runtimes.length > 0;
    const hasAgents = agents.length > 0;
    const { formAgent, isFormOpen, openForm, onFormOpenChange } =
        useAgentFormDialog(agents, canCreate);
    const sortedAgents = [...agents].sort(
        (first, second) => agentListRank(first) - agentListRank(second),
    );

    // A machine paired in another window should appear here without a refresh.
    usePollWhile(reloadRuntimes, !canCreate);

    setLayoutProps({
        breadcrumbs: [{ title: 'Agents', href: agentsIndex() }],
    });

    return (
        <>
            <Head title="Agents" />

            <div className="min-h-full space-y-6 bg-background px-4 py-5 md:px-8 md:py-6.5">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-bold text-foreground">
                            Agents
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {hasAgents
                                ? overviewDescription(agents)
                                : 'Workers that pick up tasks in this workspace.'}
                        </p>
                    </div>
                    <div className="flex shrink-0 gap-2">
                        <Button
                            variant="outline"
                            className="h-11 md:h-9"
                            asChild
                        >
                            <Link href={runtimesIndex()}>Runtimes</Link>
                        </Button>
                        {hasAgents ? (
                            <Button
                                onClick={() => openForm(null)}
                                disabled={!canCreate}
                                className="h-11 md:h-9"
                            >
                                Create agent
                            </Button>
                        ) : null}
                    </div>
                </div>

                {canCreate ? null : <RuntimePairingHint />}

                {hasAgents ? (
                    <ul
                        aria-label="Agents"
                        className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
                    >
                        {sortedAgents.map((agent) => (
                            <AgentCard key={agent.public_id} agent={agent} />
                        ))}
                    </ul>
                ) : (
                    <AgentsEmptyState
                        canCreate={canCreate}
                        onCreate={() => openForm(null)}
                    />
                )}

                <div className="max-w-xl">
                    <RuntimeRiskNotice variant="box" />
                </div>
            </div>

            <AgentFormDialog
                agent={formAgent}
                runtimes={runtimes}
                presets={personalityPresets}
                open={isFormOpen}
                onOpenChange={onFormOpenChange}
            />
        </>
    );
}
