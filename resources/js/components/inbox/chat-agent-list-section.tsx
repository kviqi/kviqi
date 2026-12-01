import { router } from '@inertiajs/react';
import { ChatAgentListItem } from '@/components/inbox/chat-agent-list-item';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import { NEW_AGENT } from '@/hooks/use-agent-form-dialog';
import type { TChatAgentData } from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';
import { index as agentsIndex } from '@/routes/agents';

export interface IChatAgentListSectionProps {
    chatAgents: TChatAgentData[];
    /** Your direct conversations with agents, by agent public id. */
    conversationsByAgent: Map<string, TConversationData>;
    activePublicId?: string;
    /** Said when the group is empty; "No agents match." while filtering. */
    emptyText: string;
}

/**
 * Agents, first in the Chat sidebar: every agent you can chat with, yours
 * and shared ones, whether or not you have written to it yet. Its "+" makes
 * a new agent on the Agents page.
 */
export function ChatAgentListSection({
    chatAgents,
    conversationsByAgent,
    activePublicId,
    emptyText,
}: IChatAgentListSectionProps) {
    return (
        <SidebarPanelGroup
            title="Agents"
            action={{
                label: 'Create agent',
                onClick: () =>
                    router.visit(agentsIndex({ query: { [NEW_AGENT]: 1 } })),
            }}
            emptyText={chatAgents.length > 0 ? null : emptyText}
        >
            {chatAgents.map((chatAgent) => {
                const conversation =
                    conversationsByAgent.get(chatAgent.agent.public_id) ?? null;

                return (
                    <ChatAgentListItem
                        key={chatAgent.agent.public_id}
                        chatAgent={chatAgent}
                        conversation={conversation}
                        isActive={
                            (conversation?.public_id ??
                                chatAgent.conversation_public_id) ===
                            activePublicId
                        }
                    />
                );
            })}
        </SidebarPanelGroup>
    );
}
