import { Link } from '@inertiajs/react';
import { ChatContextTasks } from '@/components/containers/chat-context-tasks';
import { TaskAgentChatEmpty } from '@/components/containers/task-agent-chat-empty';
import { TaskAgentChatThread } from '@/components/containers/task-agent-chat-thread';
import type { TContainerData } from '@/components/containers/types';
import { Skeleton } from '@/components/ui/skeleton';
import type { IOpenTaskAgentChat } from '@/hooks/use-task-agent-chat';
import type { IUseTaskAgentChatPanelReturn } from '@/hooks/use-task-agent-chat-panel';
import { CLEAR_CHAT_COMMAND } from '@/hooks/use-task-agent-chat-panel';
import { conversationAgent } from '@/lib/conversation-helpers';
import { index as agentsIndex } from '@/routes/agents';

export interface ITaskAgentChatBodyProps {
    container: TContainerData;
    chat: IOpenTaskAgentChat | null;
    panel: IUseTaskAgentChatPanelReturn;
}

/**
 * Under the panel's header: the open chat, or the first message to the
 * agent when you have no chat with it here, a skeleton while either loads,
 * and a way to add an agent when you have none.
 */
export function TaskAgentChatBody({
    container,
    chat,
    panel,
}: ITaskAgentChatBodyProps) {
    const agentName = panel.agentChat?.agent.name ?? 'the agent';
    const startOver = () => void panel.startOver();
    const context = (
        <ChatContextTasks
            tasks={panel.tasks}
            canChange={panel.canChangeTasks}
            emptyText={`the whole ${container.type}. Select tasks to ask about them.`}
            className="shrink-0 px-3 pt-2 pb-1 sm:px-5"
        />
    );

    if (chat) {
        const isJustYouAndAgent =
            chat.conversation.participants.length === 1 &&
            conversationAgent(chat.conversation) !== null;

        return (
            <TaskAgentChatThread
                chat={chat}
                context={context}
                onClear={startOver}
                footer={
                    <p className="-mt-2 shrink-0 px-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] text-xs text-muted-foreground sm:px-5">
                        {isJustYouAndAgent
                            ? `Only you and ${agentName} see this chat. `
                            : null}
                        Type {CLEAR_CHAT_COMMAND} to start a new one.
                    </p>
                }
            />
        );
    }

    if (panel.agentChats === undefined || panel.isOpeningChat) {
        return <TaskAgentChatSkeleton />;
    }

    if (panel.agentChats.length === 0) {
        return (
            <div className="flex flex-1 flex-col items-center justify-center gap-1 px-6 text-center">
                <p className="text-[15px] font-semibold">No agent yet</p>
                <p className="text-[13px] text-muted-foreground">
                    <Link
                        href={agentsIndex()}
                        className="font-medium underline"
                    >
                        Add an agent
                    </Link>{' '}
                    to chat with it about these tasks.
                </p>
            </div>
        );
    }

    return (
        <TaskAgentChatEmpty
            key={panel.agentChat?.agent.public_id}
            agentName={agentName}
            context={context}
            processing={panel.isStarting}
            canSend={panel.agentChat !== null}
            error={panel.startError}
            onSend={panel.sendFirstMessage}
            onClear={startOver}
        />
    );
}

/** A few message shapes while the chat loads. */
function TaskAgentChatSkeleton() {
    return (
        <div aria-busy className="flex flex-1 flex-col gap-4 px-4 py-5">
            <Skeleton className="h-14 w-3/4 rounded-xl" />
            <Skeleton className="ml-auto h-10 w-1/2 rounded-xl" />
            <Skeleton className="h-20 w-4/5 rounded-xl" />
            <Skeleton className="mt-auto h-24 w-full rounded-[10px]" />
        </div>
    );
}
