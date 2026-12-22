import { AddAgentMenu } from '@/components/inbox/add-agent-menu';
import { UserAvatar } from '@/components/user-avatar';
import { participantOwnerLabel } from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationAgentsBarProps {
    conversation: TConversationData;
}

/**
 * "Agents here", under a chat's or channel's header: each agent in it and
 * whose it is, and "Add an agent".
 */
export function ConversationAgentsBar({
    conversation,
}: IConversationAgentsBarProps) {
    const agents = conversation.participants.filter(
        (participant) => participant.is_agent,
    );

    return (
        <div className="flex flex-wrap items-center gap-2 border-b border-border bg-muted/40 px-3 py-2 max-sm:flex-nowrap max-sm:overflow-x-auto sm:px-5">
            <span className="shrink-0 text-[13px] font-semibold text-muted-foreground">
                {agents.length > 0 ? 'Agents here' : 'No agents here yet'}
            </span>
            <ul className="contents">
                {agents.map((participant) => (
                    <li
                        key={participant.email}
                        className="flex h-8 shrink-0 items-center gap-1.5 rounded-full border border-border bg-background py-0.5 pr-3 pl-1 text-[13px]"
                    >
                        <UserAvatar
                            user={participant}
                            variant="tile"
                            className="size-6 rounded-[6px] text-xs"
                        />
                        <span className="font-medium">{participant.name}</span>
                        <span className="text-muted-foreground">
                            · {participantOwnerLabel(participant)}
                        </span>
                    </li>
                ))}
            </ul>
            <AddAgentMenu
                conversation={conversation}
                triggerClassName="h-8 shrink-0 rounded-full border-dashed px-3 text-[13px]"
            />
        </div>
    );
}
