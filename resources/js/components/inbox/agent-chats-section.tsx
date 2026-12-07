import { Deferred, Link, usePage } from '@inertiajs/react';
import { agentChatHref } from '@/components/inbox/agent-chats-link';
import { ChatUnreadDot } from '@/components/inbox/agent-chats-unread-dot';
import { DetailsSectionHeading } from '@/components/inbox/details-section-heading';
import { Skeleton } from '@/components/ui/skeleton';
import { useNow } from '@/hooks/use-now';
import { conversationTitle } from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { formatRunDay } from '@/lib/format-run-day';
import { cn } from '@/lib/utils';

/** Where a chat lives, under its title. */
function chatPlace(chat: TConversationData): string {
    return chat.container?.name ?? 'In Chat';
}

function ChatsList() {
    const { agent_chats: chats = [] } = usePage<{
        agent_chats?: TConversationData[];
    }>().props;
    const now = useNow();

    if (chats.length === 0) {
        return (
            <p className="text-xs text-muted-foreground">
                No chats yet. Chats you start with it in a project, sprint or
                list show here.
            </p>
        );
    }

    return (
        <ul className="-mx-2 space-y-0.5">
            {chats.map((chat) => {
                const isUnread = chat.unread_count > 0;
                const day = chat.last_message?.created_at ?? chat.updated_at;

                return (
                    <li key={chat.public_id}>
                        <Link
                            href={agentChatHref(chat)}
                            className="flex min-h-11 items-center gap-2 rounded-[7px] px-2 py-1 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span className="min-w-0 flex-1">
                                <span
                                    className={cn(
                                        'block truncate',
                                        isUnread && 'font-bold',
                                    )}
                                >
                                    {conversationTitle(chat)}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {chatPlace(chat)}
                                </span>
                            </span>
                            <time
                                dateTime={day}
                                suppressHydrationWarning
                                className="shrink-0 text-xs text-muted-foreground"
                            >
                                {formatRunDay(day, now)}
                            </time>
                            <ChatUnreadDot count={chat.unread_count} />
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * "Chats" in a direct conversation with an agent: your chats with it, those
 * in projects, sprints and lists too, newest first, each opening where it
 * lives. They load after the conversation.
 */
export function AgentChatsSection() {
    return (
        <section className="space-y-2">
            <DetailsSectionHeading title="Chats" />
            <Deferred
                data="agent_chats"
                fallback={
                    <div className="space-y-2" aria-busy>
                        <Skeleton className="h-9 w-full animate-pulse" />
                        <Skeleton className="h-9 w-4/5 animate-pulse" />
                        <Skeleton className="h-9 w-3/5 animate-pulse" />
                    </div>
                }
            >
                <ChatsList />
            </Deferred>
        </section>
    );
}
