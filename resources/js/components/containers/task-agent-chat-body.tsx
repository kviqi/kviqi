import { Link } from '@inertiajs/react';
import { ChatPanelTasks } from '@/components/containers/chat-panel-tasks';
import { TaskAgentChatEmpty } from '@/components/containers/task-agent-chat-empty';
import { TaskAgentChatThread } from '@/components/containers/task-agent-chat-thread';
import type { TContainerData } from '@/components/containers/types';
import { Skeleton } from '@/components/ui/skeleton';
import type { IOpenTaskAgentChat } from '@/hooks/use-task-agent-chat';
import type { IUseTaskAgentChatPanelReturn } from '@/hooks/use-task-agent-chat-panel';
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
        <ChatPanelTasks
            tasks={panel.tasks}
            canChange={panel.canChangeTasks}
            containerType={container.type}
        />
    );

    if (chat) {
        return (
            <TaskAgentChatThread
                chat={chat}
                agentName={agentName}
                taskCount={panel.tasks.tasks.length}
                containerType={container.type}
                context={context}
                onClear={startOver}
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
            taskCount={panel.tasks.tasks.length}
            containerType={container.type}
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
