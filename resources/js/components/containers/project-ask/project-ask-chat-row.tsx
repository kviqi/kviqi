import { Link } from '@inertiajs/react';
import { ChatUnreadDot } from '@/components/inbox/agent-chats-unread-dot';
import { UserAvatar } from '@/components/user-avatar';
import { useNow } from '@/hooks/use-now';
import {
    conversationAgent,
    conversationTitle,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { formatRunDay } from '@/lib/format-run-day';
import { cn } from '@/lib/utils';
import { show as projectAsk } from '@/routes/containers/ask';

export interface IProjectAskChatRowProps {
    containerPublicId: string;
    chat: TConversationData;
}

/** A message as one plain line: no markdown marks, no line breaks. */
function previewLine(body: string): string {
    return body
        .replace(/[#>*_`~[\]]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
}

/** Who wrote the last message and what it says, or that nothing is said yet. */
function lastMessagePreview(chat: TConversationData): string {
    const message = chat.last_message;

    if (message === null) {
        return 'No messages yet';
    }

    const author = message.is_mine ? 'You' : message.author.name;

    return `${author}: ${previewLine(message.body)}`;
}

function taskCountLabel(count: number): string {
    return count === 1 ? '1 task' : `${count} tasks`;
}

/**
 * One of your chats in a project's Ask tab: its agent, title, how many tasks
 * it is about, its last message, when, and a dot while it has unread
 * messages. It opens the chat.
 */
export function ProjectAskChatRow({
    containerPublicId,
    chat,
}: IProjectAskChatRowProps) {
    const now = useNow();
    const agent = conversationAgent(chat);
    const isUnread = chat.unread_count > 0;
    const day = chat.last_message?.created_at ?? chat.updated_at;

    return (
        <Link
            href={projectAsk.url(containerPublicId, {
                query: { chat: chat.public_id },
            })}
            className="flex min-h-14 items-center gap-3 rounded-lg px-3 py-2 hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <UserAvatar
                user={{
                    name: agent?.name ?? conversationTitle(chat),
                    avatar_emoji: agent?.avatar_emoji,
                }}
                variant="tile"
                className="size-9 rounded-lg text-xs"
            />
            <div className="min-w-0 flex-1">
                <div className="flex items-baseline gap-2">
                    <span
                        className={cn(
                            'truncate text-[14.5px]',
                            isUnread ? 'font-bold' : 'font-medium',
                        )}
                    >
                        {conversationTitle(chat)}
                    </span>
                    <span className="shrink-0 text-xs text-muted-foreground">
                        {agent ? agent.name : null}
                        {chat.attached_task_count > 0
                            ? `${agent ? ' · ' : ''}${taskCountLabel(chat.attached_task_count)}`
                            : null}
                    </span>
                </div>
                <p
                    className={cn(
                        'truncate text-[13px]',
                        isUnread ? 'text-foreground' : 'text-muted-foreground',
                    )}
                >
                    {lastMessagePreview(chat)}
                </p>
            </div>
            <time
                dateTime={day}
                suppressHydrationWarning
                className="shrink-0 text-xs text-muted-foreground"
            >
                {formatRunDay(day, now)}
            </time>
            <ChatUnreadDot count={chat.unread_count} />
        </Link>
    );
}
