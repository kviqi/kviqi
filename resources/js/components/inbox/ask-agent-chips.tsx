import { UserAvatar } from '@/components/user-avatar';
import type { IConversationMentionCandidate } from '@/lib/conversation-mentions';

export interface IAskAgentChipsProps {
    /** The agents that answer when tagged. */
    agents: IConversationMentionCandidate[];
    onAsk(agent: IConversationMentionCandidate): void;
}

/**
 * "Ask" and a button per agent that answers here, under a chat's or
 * channel's reply box: each tags its agent with `@` in the message.
 */
export function AskAgentChips({ agents, onAsk }: IAskAgentChipsProps) {
    if (agents.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-1.5 px-3 pb-1 max-md:order-first max-md:basis-full max-md:flex-nowrap max-md:overflow-x-auto max-md:pt-1.5">
            <span className="text-xs text-muted-foreground">Ask</span>
            {agents.map((agent) => (
                <button
                    key={agent.email}
                    type="button"
                    onClick={() => onAsk(agent)}
                    aria-label={`Tag ${agent.name}`}
                    className="flex h-11 shrink-0 items-center gap-1.5 rounded-full border border-border bg-background py-0.5 pr-2.5 pl-1 text-[13px] font-medium transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:h-7"
                >
                    <UserAvatar
                        user={agent}
                        variant="tile"
                        className="size-5 rounded-[5px] text-[10px]"
                    />
                    {agent.name}
                </button>
            ))}
        </div>
    );
}
