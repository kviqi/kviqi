import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { AssignedAvatarStack } from '@/components/containers/task-assign-box-parts';
import { AddMembersButton } from '@/components/inbox/add-members-button';
import { AgentChatHeading } from '@/components/inbox/agent-chat-heading';
import { ChannelName } from '@/components/inbox/channel-name';
import { ConversationNotificationsMenu } from '@/components/inbox/conversation-notifications-menu';
import { BookmarkToggle } from '@/components/sidebar/bookmark-toggle';
import { Button } from '@/components/ui/button';
import type { TAgentData } from '@/lib/agent-kinds';
import { isChatAgentWorking } from '@/lib/chat-agents';
import type { TChatAgentData } from '@/lib/chat-agents';
import {
    conversationTitle,
    isGroupConversation,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { conversationSubtitle } from '@/lib/conversation-subtitle';
import { index as inboxIndex } from '@/routes/inbox';

export interface IConversationHeaderProps {
    conversation: TConversationData;
    /** The agent in this conversation, when it is one of yours. */
    agent: TAgentData | null;
    /** The agent a direct chat is with, which then leads the header. */
    chatAgent: TChatAgentData | null;
    onToggleDetails(): void;
}

/**
 * A channel's `#name`, a chat's title, or who you are talking to, with a
 * line about it (an agent's own heading and a link to it in a chat with
 * one), everyone's avatars, Add people for chats and channels, which
 * messages pop up, the bookmark toggle and the Details button.
 */
export function ConversationHeader({
    conversation,
    agent,
    chatAgent,
    onToggleDetails,
}: IConversationHeaderProps) {
    const { auth } = usePage().props;
    const isGroup = isGroupConversation(conversation);
    const title = conversationTitle(conversation);

    return (
        <header className="sticky top-0 z-10 flex min-h-14 items-center gap-2 border-b border-border bg-background px-2 py-1.5 sm:min-h-16 sm:gap-3 sm:px-5 sm:py-2.5">
            <Button
                asChild
                variant="ghost"
                size="icon"
                className="size-11 md:hidden"
            >
                <Link href={inboxIndex()} aria-label="Back to Messages">
                    <ArrowLeft />
                </Link>
            </Button>
            {chatAgent ? (
                <AgentChatHeading
                    agent={chatAgent.agent}
                    isWorking={isChatAgentWorking(chatAgent, conversation)}
                />
            ) : (
                <>
                    <div className="min-w-0 flex-1">
                        <h2 className="truncate text-lg leading-tight font-bold">
                            {conversation.kind === 'channel' ? (
                                <ChannelName name={title} />
                            ) : (
                                title
                            )}
                        </h2>
                        <p className="truncate text-[13px] text-muted-foreground">
                            {conversationSubtitle(conversation, agent)}
                        </p>
                    </div>
                    {conversation.kind === 'channel' ? null : (
                        <span aria-hidden className="hidden sm:flex">
                            <AssignedAvatarStack
                                people={[
                                    {
                                        name: auth.user.name,
                                        email: auth.user.email,
                                    },
                                    ...conversation.participants,
                                ]}
                                currentUser={auth.user}
                                avatarClassName="size-7 rounded-[7px] text-xs"
                            />
                        </span>
                    )}
                </>
            )}
            {isGroup ? (
                <AddMembersButton
                    conversation={conversation}
                    variant="header"
                />
            ) : null}
            <ConversationNotificationsMenu conversation={conversation} />
            <BookmarkToggle
                kind="conversation"
                targetPublicId={conversation.public_id}
            />
            <Button
                type="button"
                variant="outline"
                onClick={onToggleDetails}
                className="min-h-11 rounded-lg md:min-h-9"
            >
                Details
            </Button>
        </header>
    );
}
