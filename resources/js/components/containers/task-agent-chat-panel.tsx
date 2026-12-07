import type { CSSProperties } from 'react';
import { TaskAgentChatBody } from '@/components/containers/task-agent-chat-body';
import { TaskAgentChatPanelHeader } from '@/components/containers/task-agent-chat-panel-header';
import { TaskAgentChatResizeHandle } from '@/components/containers/task-agent-chat-resize-handle';
import type { TContainerData } from '@/components/containers/types';
import type { IUseTaskAgentChatReturn } from '@/hooks/use-task-agent-chat';
import { useTaskAgentChatFocus } from '@/hooks/use-task-agent-chat-focus';
import { useTaskAgentChatPanel } from '@/hooks/use-task-agent-chat-panel';
import { useTaskAgentChatWidth } from '@/hooks/use-task-agent-chat-width';
import { conversationTitle } from '@/lib/conversation-helpers';

export interface ITaskAgentChatPanelProps {
    container: TContainerData;
    /** The open chat (`?chat=`), and opening and closing one. */
    agentChat: IUseTaskAgentChatReturn;
    /** The message box should take the cursor, such as from "Ask an agent". */
    isFocusRequested: boolean;
    onFocused(): void;
    onClose(): void;
}

/**
 * The chat with an agent beside the task list: pick the agent, see your
 * latest chat with it here, the tasks it is about, and the reply box. From
 * `lg` up it sits beside the list and can be resized; between `md` and `lg`
 * it slides over the list; on phones it fills the screen.
 */
export function TaskAgentChatPanel({
    container,
    agentChat,
    isFocusRequested,
    onFocused,
    onClose,
}: ITaskAgentChatPanelProps) {
    const panel = useTaskAgentChatPanel(container.public_id, agentChat);
    const { width } = useTaskAgentChatWidth();
    const panelRef = useTaskAgentChatFocus(isFocusRequested, onFocused);
    const { chat } = agentChat;
    const agentName = panel.agentChat?.agent.name ?? 'the agent';

    return (
        <aside
            ref={panelRef}
            aria-label={`Chat with ${agentName}`}
            style={{ '--chat-panel-width': `${width}px` } as CSSProperties}
            className="fixed inset-0 z-50 flex flex-col bg-background md:top-13 md:left-auto md:z-40 md:w-[420px] md:animate-in md:border-l md:border-border md:shadow-dialog md:duration-200 md:slide-in-from-right lg:sticky lg:top-0 lg:z-20 lg:h-[calc(100dvh-3.25rem)] lg:w-(--chat-panel-width) lg:shrink-0 lg:animate-none lg:self-start lg:shadow-none"
        >
            <TaskAgentChatResizeHandle />
            <TaskAgentChatPanelHeader
                container={container}
                picker={{
                    agentChats: panel.agentChats,
                    agentChat: panel.agentChat,
                    title: chat
                        ? conversationTitle(chat.conversation)
                        : 'New chat',
                    onSelect: panel.selectAgent,
                }}
                isStarting={panel.isStarting}
                onNewChat={() => void panel.startOver()}
                onClose={onClose}
            />
            <TaskAgentChatBody
                container={container}
                chat={chat}
                panel={panel}
            />
        </aside>
    );
}
