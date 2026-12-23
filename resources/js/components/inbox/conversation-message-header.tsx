import { AgentTag } from '@/components/inbox/agent-tag';
import { ApprovalBadge } from '@/components/inbox/approval-badge';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { MessageEditedMark } from '@/components/inbox/message-edited-mark';
import { QuestionBadge } from '@/components/inbox/question-badge';
import { RelativeTime } from '@/components/relative-time';
import type { TConversationMessageData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IConversationMessageHeaderProps {
    message: TConversationMessageData;
    nameClassName?: string;
    /** Leaves out the plain "Agent" tag, where only an agent can answer. */
    hidesAgentTag?: boolean;
}

/**
 * "Tool" for a connected tool; for an agent "Agent", or in a chat or channel
 * whose agent it is, such as "Anna's agent".
 */
function authorTag(
    message: TConversationMessageData,
    isGroup: boolean,
): string | null {
    if (message.is_tool) {
        return 'Tool';
    }

    if (!message.author.is_agent) {
        return null;
    }

    return isGroup && message.agent_owner_name
        ? `${message.agent_owner_name}'s agent`
        : 'Agent';
}

/**
 * The author's name in bold, a tag for an agent or a tool, the time and
 * whether it was edited, and what kind of message it is when it asks for
 * something.
 */
export function ConversationMessageHeader({
    message,
    nameClassName = 'text-[15px]',
    hidesAgentTag = false,
}: IConversationMessageHeaderProps) {
    const { isGroup } = useMessageListContext();
    const tag = authorTag(message, isGroup);

    return (
        <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span className={cn('font-bold text-foreground', nameClassName)}>
                {message.author.name}
            </span>
            {tag && !(hidesAgentTag && tag === 'Agent') ? (
                <AgentTag label={tag} />
            ) : null}
            <RelativeTime value={message.created_at} format="clock" />
            <MessageEditedMark message={message} />
            {message.kind === 'question' ? <QuestionBadge /> : null}
            {message.kind === 'approval' ? <ApprovalBadge /> : null}
        </div>
    );
}
