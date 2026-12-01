import { PageCard } from '@/components/page-card';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import type { TAgentData } from '@/lib/agent-kinds';
import { agentToolLabel } from '@/lib/agent-tools';
import { cn } from '@/lib/utils';

export interface IAgentSetupCardProps {
    agent: TAgentData;
}

const MUTED_CLASS = 'text-muted-foreground';

/** "Setup": the machine it runs on and whether it is online, tool, model and kind. */
export function AgentSetupCard({ agent }: IAgentSetupCardProps) {
    return (
        <PageCard title="Setup">
            <dl className="mt-2.5 grid grid-cols-[96px_minmax(0,1fr)] gap-y-2.5 text-sm">
                <dt className={MUTED_CLASS}>Runs on</dt>
                <dd className="flex min-w-0 flex-wrap items-center gap-x-2">
                    {agent.runtime_name === null ? (
                        <span className={MUTED_CLASS}>No machine picked</span>
                    ) : (
                        <>
                            <span className="truncate">
                                {agent.runtime_name}
                            </span>
                            <span
                                className={cn(
                                    'inline-flex items-center gap-1.5 text-[12.5px]',
                                    agent.runtime_is_online
                                        ? 'text-[color-mix(in_oklab,var(--color-messages-done)_85%,var(--foreground))]'
                                        : MUTED_CLASS,
                                )}
                            >
                                <span
                                    aria-hidden
                                    className={cn(
                                        'size-[7px] rounded-full',
                                        agent.runtime_is_online
                                            ? 'bg-messages-done'
                                            : 'bg-muted-foreground/60',
                                    )}
                                />
                                {agent.runtime_is_online ? 'Online' : 'Offline'}
                            </span>
                        </>
                    )}
                </dd>
                <dt className={MUTED_CLASS}>Tool</dt>
                <dd className={cn(agent.tool === null && MUTED_CLASS)}>
                    {agent.tool === null
                        ? 'None picked'
                        : agentToolLabel(agent.tool)}
                </dd>
                <dt className={MUTED_CLASS}>Model</dt>
                <dd
                    className={cn(
                        'break-words',
                        agent.model === null && MUTED_CLASS,
                    )}
                >
                    {agent.model ?? "The tool's default"}
                </dd>
                <dt className={MUTED_CLASS}>Kind</dt>
                <dd>{AGENT_KIND_LABELS[agent.kind]}</dd>
            </dl>
        </PageCard>
    );
}
