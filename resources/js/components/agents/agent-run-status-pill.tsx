import { StatusPill } from '@/components/status-sets/status-pill';
import {
    AGENT_RUN_STATUS_COLORS,
    AGENT_RUN_STATUS_LABELS,
} from '@/lib/agent-run-status';

export interface IAgentRunStatusPillProps {
    status: App.Enums.AgentRunStatus;
    className?: string;
}

/** A run's status as a pill: its name on a soft tint, never color alone. */
export function AgentRunStatusPill({
    status,
    className,
}: IAgentRunStatusPillProps) {
    return (
        <StatusPill
            name={AGENT_RUN_STATUS_LABELS[status]}
            color={AGENT_RUN_STATUS_COLORS[status]}
            className={className}
        />
    );
}
