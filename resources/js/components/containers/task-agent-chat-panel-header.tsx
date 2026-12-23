import { Link } from '@inertiajs/react';
import { MessagesSquare, SquarePen, X } from 'lucide-react';
import type { ComponentProps } from 'react';
import { TaskAgentChatAgentPicker } from '@/components/containers/task-agent-chat-agent-picker';
import type { ITaskAgentChatAgentPickerProps } from '@/components/containers/task-agent-chat-agent-picker';
import type { TContainerData } from '@/components/containers/types';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';
import { show as projectAsk } from '@/routes/containers/ask';
import { store as storeDirect } from '@/routes/inbox/direct';

const ICON_BUTTON_CLASS = 'size-11 shrink-0 text-muted-foreground md:size-8';

export interface ITaskAgentChatPanelHeaderProps {
    container: TContainerData;
    picker: ITaskAgentChatAgentPickerProps;
    isStarting: boolean;
    onNewChat(): void;
    onClose(): void;
}

/**
 * The chat panel's header: the agent picker with the chat's title, "New
 * chat", a link to all your chats with the agent, and close.
 */
export function TaskAgentChatPanelHeader({
    container,
    picker,
    isStarting,
    onNewChat,
    onClose,
}: ITaskAgentChatPanelHeaderProps) {
    const agent = picker.agentChat?.agent ?? null;

    return (
        <header className="flex min-h-13 shrink-0 items-center gap-1 border-b border-border px-2 py-1 sm:px-3">
            <TaskAgentChatAgentPicker {...picker} />
            {agent ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onNewChat}
                    disabled={isStarting}
                    aria-label="New chat"
                    title={`New chat (${CLEAR_CHAT_COMMAND})`}
                    className={ICON_BUTTON_CLASS}
                >
                    {isStarting ? <Spinner /> : <SquarePen />}
                </Button>
            ) : null}
            {agent ? (
                <Button
                    asChild
                    variant="ghost"
                    size="icon"
                    className={ICON_BUTTON_CLASS}
                >
                    <Link
                        {...allChatsLinkProps(container, agent.public_id)}
                        aria-label={`All chats with ${agent.name}`}
                        title="All chats"
                    >
                        <MessagesSquare />
                    </Link>
                </Button>
            ) : null}
            <Button
                type="button"
                variant="ghost"
                size="icon"
                onClick={onClose}
                aria-label="Close chat panel"
                title="Close (Ctrl/⌘ J)"
                className={ICON_BUTTON_CLASS}
            >
                <X />
            </Button>
        </header>
    );
}

/**
 * Where your chats with the agent are listed: a project's Ask tab, or for a
 * sprint or list your conversation with the agent in Chat (started the
 * first time, as the Chat sidebar does), whose details list them all.
 */
function allChatsLinkProps(
    container: TContainerData,
    agentPublicId: string,
): ComponentProps<typeof Link> {
    if (container.type === 'project') {
        return { href: projectAsk(container.public_id) };
    }

    return {
        href: storeDirect(),
        method: 'post',
        data: { agent_public_id: agentPublicId },
        as: 'button',
    };
}
