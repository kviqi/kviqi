import { Check, ChevronDown } from 'lucide-react';
import { TaskAgentWorkingIndicator } from '@/components/containers/task-agent-working-indicator';
import { ChatUnreadDot } from '@/components/inbox/agent-chats-unread-dot';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { UserAvatar } from '@/components/user-avatar';

type TContainerAgentChatData =
    App.Actions.Conversation.Data.ContainerAgentChatData;

export interface ITaskAgentChatAgentPickerProps {
    /** Undefined while they load. */
    agentChats: TContainerAgentChatData[] | undefined;
    agentChat: TContainerAgentChatData | null;
    /** The open chat's title, or what an empty one says. */
    title: string;
    onSelect(agentPublicId: string): void;
}

/**
 * The agent the panel talks to, with the chat's title under it. It opens a
 * list of every agent you can use, each with a dot while your chats with it
 * here have unread messages and "Working" while it answers in one.
 */
export function TaskAgentChatAgentPicker({
    agentChats,
    agentChat,
    title,
    onSelect,
}: ITaskAgentChatAgentPickerProps) {
    if (agentChats === undefined) {
        return (
            <div className="flex min-w-0 flex-1 items-center gap-2.5" aria-busy>
                <Skeleton className="size-9 shrink-0 rounded-lg" />
                <div className="flex-1 space-y-1.5">
                    <Skeleton className="h-3.5 w-24" />
                    <Skeleton className="h-3 w-36" />
                </div>
            </div>
        );
    }

    const agent = agentChat?.agent;
    const isPicked = (item: TContainerAgentChatData): boolean =>
        item.agent.public_id === agent?.public_id;
    const otherUnreadCount = agentChats
        .filter((item) => !isPicked(item))
        .reduce((count, item) => count + item.unread_count, 0);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                disabled={agentChats.length === 0}
                className="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg p-1 text-left transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
            >
                <span className="relative flex shrink-0">
                    <UserAvatar
                        user={{
                            name: agent?.name ?? 'Agent',
                            avatar_emoji: agent?.avatar_emoji,
                        }}
                        variant="tile"
                        className="size-9 rounded-lg text-[15px]"
                    />
                    {agentChat?.is_working ? (
                        <span
                            aria-hidden
                            className="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-messages-working ring-2 ring-background"
                        />
                    ) : null}
                </span>
                <span className="flex min-w-0 flex-1 flex-col leading-tight">
                    <span className="flex items-center gap-1">
                        <span className="truncate text-[15px] font-bold">
                            {agent?.name ?? 'No agent'}
                        </span>
                        <ChevronDown
                            aria-hidden
                            className="size-4 shrink-0 text-muted-foreground"
                        />
                        <ChatUnreadDot
                            count={otherUnreadCount}
                            className="ml-0.5"
                        />
                    </span>
                    <span className="truncate text-[13px] text-muted-foreground">
                        {title}
                    </span>
                </span>
                <span className="sr-only">
                    {agentChat?.is_working ? ', working. ' : ''}Change agent
                </span>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                collisionPadding={12}
                className="w-72 rounded-xl p-1.5"
            >
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    Chat with
                </DropdownMenuLabel>
                {agentChats.map((item) => (
                    <DropdownMenuItem
                        key={item.agent.public_id}
                        onSelect={() => onSelect(item.agent.public_id)}
                        className="min-h-11 gap-2.5 md:min-h-9"
                    >
                        <UserAvatar
                            user={item.agent}
                            variant="tile"
                            className="size-6 shrink-0 rounded-[6px] text-[12px]"
                        />
                        <span className="min-w-0 flex-1 truncate">
                            {item.agent.name}
                        </span>
                        {item.is_working ? (
                            <TaskAgentWorkingIndicator label="Working" />
                        ) : null}
                        <ChatUnreadDot count={item.unread_count} />
                        {isPicked(item) ? (
                            <Check
                                aria-hidden
                                className="size-4 text-primary"
                            />
                        ) : null}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
