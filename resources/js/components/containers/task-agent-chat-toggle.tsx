import { MessageSquareText } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface ITaskAgentChatToggleProps {
    isOpen: boolean;
    /** Unread messages in your chats here; undefined while it loads. */
    unreadCount: number | undefined;
    onToggle(): void;
}

/**
 * "Chat" in the task toolbar: opens and closes the agent chat panel, as
 * Ctrl+J (Cmd+J) does, with a dot while your chats here have unread messages.
 */
export function TaskAgentChatToggle({
    isOpen,
    unreadCount = 0,
    onToggle,
}: ITaskAgentChatToggleProps) {
    const hasUnread = unreadCount > 0;

    return (
        <button
            type="button"
            aria-pressed={isOpen}
            onClick={onToggle}
            title={`${isOpen ? 'Close' : 'Open'} agent chat (Ctrl/⌘ J)`}
            className={cn(
                'relative inline-flex h-[30px] items-center gap-1.5 rounded-[7px] border border-input bg-background px-2.5 text-[13px] text-foreground/80 transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring pointer-coarse:h-11',
                isOpen && 'border-primary/40 bg-primary/5 text-foreground',
            )}
        >
            <MessageSquareText aria-hidden className="size-[15px]" />
            Chat
            {hasUnread ? (
                <span className="absolute -top-1 -right-1 size-2.5 rounded-full bg-primary ring-2 ring-background">
                    <span className="sr-only">
                        {unreadCount === 1
                            ? ', 1 unread message'
                            : `, ${unreadCount} unread messages`}
                    </span>
                </span>
            ) : null}
        </button>
    );
}
