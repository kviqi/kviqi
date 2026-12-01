import { useAgentRunEvents } from '@/hooks/use-agent-run-events';
import type { TAgentRunEventData } from '@/hooks/use-agent-run-events';
import type { TAgentRunData } from '@/hooks/use-agent-runs';

function describeEvent(event: TAgentRunEventData): string {
    const { payload, type } = event;

    switch (type) {
        case 'run.started':
            return 'Started';
        case 'run.completed':
            return 'Finished';
        case 'run.failed':
            return `Failed: ${String(payload.message ?? 'unknown error')}`;
        case 'run.external_link':
            return `${String(payload.label ?? 'Link')}: ${String(payload.url ?? '')}`;
        case 'progress.updated':
            return `Progress: ${String(payload.percent)}%`;
        case 'tool.called':
            return `Used ${String(payload.tool ?? 'a tool')}`;
        case 'agent.message.completed':
            return String(payload.text ?? '');
        default:
            return type;
    }
}

export interface IAgentRunTimelineProps {
    run: TAgentRunData;
}

/** A run's steps, loaded when shown and kept fresh while the run is active. */
export function AgentRunTimeline({ run }: IAgentRunTimelineProps) {
    const events = useAgentRunEvents(run.public_id, run.is_active);

    if (events.length === 0) {
        return <p className="text-xs text-muted-foreground">No steps yet.</p>;
    }

    return (
        <ol className="space-y-1">
            {events.map((event) => (
                <li
                    key={event.seq}
                    className="text-xs whitespace-pre-wrap text-foreground/85"
                >
                    {describeEvent(event)}
                </li>
            ))}
        </ol>
    );
}
