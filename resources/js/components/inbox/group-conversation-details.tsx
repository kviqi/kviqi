import { AddAgentMenu } from '@/components/inbox/add-agent-menu';
import { AgentMemorySection } from '@/components/inbox/agent-memory-section';
import { ChannelAboutSection } from '@/components/inbox/channel-about-section';
import { ChannelToolsSection } from '@/components/inbox/channel-tools-section';
import { ChatRenameForm } from '@/components/inbox/chat-rename-form';
import { ConversationMembersSection } from '@/components/inbox/conversation-members-section';
import { ConversationTasksSection } from '@/components/inbox/conversation-tasks-section';
import { LeaveChatButton } from '@/components/inbox/leave-chat-button';
import { useChannelTools } from '@/hooks/use-channel-tools';
import { conversationNoun } from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IGroupConversationDetailsProps {
    conversation: TConversationData;
}

/**
 * A chat's or channel's details: a channel's About, the members, a
 * channel's connected tools (for its creator and stack admins), the tasks
 * made from it, a chat's name, then adding an agent and leaving.
 */
export function GroupConversationDetails({
    conversation,
}: IGroupConversationDetailsProps) {
    const tools = useChannelTools(conversation);
    const isChannel = conversation.kind === 'channel';
    const place = conversationNoun(conversation);

    return (
        <div className="space-y-6 text-sm">
            {isChannel ? (
                <ChannelAboutSection conversation={conversation} />
            ) : null}
            <ConversationMembersSection conversation={conversation} />
            {isChannel && tools !== null ? (
                <ChannelToolsSection
                    conversation={conversation}
                    tools={tools}
                />
            ) : null}
            <ConversationTasksSection place={place} />
            {conversation.replies_start_agent ? (
                <AgentMemorySection
                    title="What your agent remembers"
                    place={place}
                />
            ) : null}
            {isChannel ? null : (
                <ChatRenameForm
                    key={conversation.title ?? ''}
                    conversationPublicId={conversation.public_id}
                    title={conversation.title ?? ''}
                />
            )}
            <div className="space-y-2 border-t border-border pt-4">
                <AddAgentMenu conversation={conversation} />
                <LeaveChatButton conversation={conversation} />
            </div>
        </div>
    );
}
