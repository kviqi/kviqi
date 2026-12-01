import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import type { CSSProperties } from 'react';
import { AgentRunTimeline } from '@/components/agent-runs/agent-run-timeline';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type { TAgentRunData } from '@/hooks/use-agent-runs';
import { agentRunOutcomeLabel } from '@/lib/agent-run-format';
import { AGENT_RUN_STATUS_COLORS } from '@/lib/agent-run-status';
import { cn } from '@/lib/utils';

export interface IAgentRunOutcomeProps {
    run: TAgentRunData;
}

/**
 * How a finished run went, "Run finished · 7 min · $0.18", in a small card
 * that opens to the run's steps.
 */
export function AgentRunOutcome({ run }: IAgentRunOutcomeProps) {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Collapsible
            open={isOpen}
            onOpenChange={setIsOpen}
            className="mt-2 rounded-lg border border-border bg-background text-[12.5px] text-muted-foreground"
        >
            <CollapsibleTrigger className="flex min-h-8 w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:min-h-11">
                <span
                    aria-hidden
                    className="size-[7px] shrink-0 rounded-full bg-(--status)"
                    style={
                        {
                            '--status': AGENT_RUN_STATUS_COLORS[run.status],
                        } as CSSProperties
                    }
                />
                <span
                    className={cn(
                        'min-w-0 flex-1 truncate',
                        run.status === 'failed' && 'text-destructive',
                    )}
                >
                    {agentRunOutcomeLabel(run)}
                </span>
                <span className="inline-flex shrink-0 items-center gap-0.5 font-semibold text-primary">
                    Steps
                    <ChevronRight
                        aria-hidden
                        className={cn(
                            'size-3.5 transition-transform',
                            isOpen && 'rotate-90',
                        )}
                    />
                </span>
            </CollapsibleTrigger>
            <CollapsibleContent className="border-t border-border px-2.5 py-2">
                {isOpen ? <AgentRunTimeline run={run} /> : null}
            </CollapsibleContent>
        </Collapsible>
    );
}
