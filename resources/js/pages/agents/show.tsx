import { Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { AgentCostCard } from '@/components/agents/agent-cost-card';
import { AgentFormDialog } from '@/components/agents/agent-form-dialog';
import { AgentInstructionsCard } from '@/components/agents/agent-instructions-card';
import { AgentPageHeader } from '@/components/agents/agent-page-header';
import {
    AgentPageTabs,
    useAgentPageTab,
} from '@/components/agents/agent-page-tabs';
import { AgentRecentRuns } from '@/components/agents/agent-recent-runs';
import { AgentRoutinesTab } from '@/components/agents/agent-routines-tab';
import { AgentSetupCard } from '@/components/agents/agent-setup-card';
import { AgentSkillsCard } from '@/components/agents/agent-skills-card';
import { AgentWorkingCard } from '@/components/agents/agent-working-card';
import { DeleteAgentDialog } from '@/components/agents/delete-agent-dialog';
import { RuntimeRiskNotice } from '@/components/agents/runtime-risk-notice';
import { NewChatDialog } from '@/components/inbox/new-chat-dialog';
import { useAgentFormDialog } from '@/hooks/use-agent-form-dialog';
import { useAgentPageLive } from '@/hooks/use-agent-page-live';
import { index as agentsIndex, show as showAgent } from '@/routes/agents';

export interface IAgentShowPageProps {
    agent: App.Actions.Agent.Data.AgentData;
    runs: App.Actions.AgentRun.Data.AgentRunSummaryData[];
    routine_count: number;
    /** Loaded when the Routines tab opens. */
    routines?: App.Actions.Routine.Data.RoutineData[];
    runtimes: App.Actions.AgentRuntime.Data.AgentRuntimeData[];
    personality_presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
    skills: App.Actions.Skill.Data.AgentSkillsData;
}

/** One agent's page: what it is doing, what it did, and how it is set up. */
export default function AgentShow({
    agent,
    runs,
    routine_count: routineCount,
    routines,
    runtimes,
    personality_presets: personalityPresets,
    skills,
}: IAgentShowPageProps) {
    const [isChatOpen, setIsChatOpen] = useState(false);
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);
    const { formAgent, isFormOpen, openForm, onFormOpenChange } =
        useAgentFormDialog([agent], runtimes.length > 0);
    const activeRun = runs.find((run) => run.is_active);
    const pastRuns = runs.filter((run) => !run.is_active);
    const onEdit = agent.can_edit ? () => openForm(agent) : undefined;
    const tab = useAgentPageTab();

    useAgentPageLive(agent.is_working || activeRun !== undefined);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Agents', href: agentsIndex() },
            { title: agent.name, href: showAgent(agent.public_id) },
        ],
    });

    return (
        <>
            <Head title={agent.name} />

            <div className="min-h-full bg-background px-4 py-5 md:px-8 md:py-6.5">
                <AgentPageHeader
                    agent={agent}
                    onChat={
                        agent.is_usable ? () => setIsChatOpen(true) : undefined
                    }
                    onEdit={onEdit}
                    onDelete={
                        agent.can_delete
                            ? () => setIsDeleteOpen(true)
                            : undefined
                    }
                />

                <div className="mt-5">
                    <AgentPageTabs value={tab} routineCount={routineCount} />
                </div>

                {tab === 'routines' ? (
                    <div className="mt-5">
                        <AgentRoutinesTab agent={agent} routines={routines} />
                    </div>
                ) : (
                    <div className="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                        <div className="flex min-w-0 flex-col gap-4">
                            {activeRun ? (
                                <AgentWorkingCard
                                    agentName={agent.name}
                                    run={activeRun}
                                />
                            ) : null}
                            <AgentRecentRuns
                                agentName={agent.name}
                                runs={pastRuns}
                            />
                        </div>
                        <div className="flex min-w-0 flex-col gap-4">
                            <AgentSetupCard agent={agent} />
                            <AgentCostCard
                                totalCostUsd={agent.total_cost_usd}
                            />
                            <AgentInstructionsCard
                                instructions={agent.instructions}
                                onEdit={onEdit}
                            />
                            <AgentSkillsCard agent={agent} skills={skills} />
                            <RuntimeRiskNotice variant="box" />
                        </div>
                    </div>
                )}
            </div>

            <AgentFormDialog
                agent={formAgent}
                runtimes={runtimes}
                presets={personalityPresets}
                open={isFormOpen}
                onOpenChange={onFormOpenChange}
            />
            <NewChatDialog
                open={isChatOpen}
                onOpenChange={setIsChatOpen}
                agents={[agent]}
                initialAgentPublicId={agent.public_id}
            />
            <DeleteAgentDialog
                agent={agent}
                open={isDeleteOpen}
                onOpenChange={setIsDeleteOpen}
            />
        </>
    );
}
