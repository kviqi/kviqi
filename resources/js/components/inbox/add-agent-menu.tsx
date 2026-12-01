import { router } from '@inertiajs/react';
import { Bot } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import type { TAgentData } from '@/lib/agent-kinds';
import { CONVERSATION_CHANGE_PROPS } from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { store as storeAgent } from '@/routes/inbox/agents';

export interface IAddAgentMenuProps {
    conversation: TConversationData;
    /** Sizes the button: full width in the details panel by default. */
    triggerClassName?: string;
}

/** "Add an agent": your own and shared agents that aren't in it yet. */
export function AddAgentMenu({
    conversation,
    triggerClassName = 'min-h-11 w-full rounded-lg md:min-h-9',
}: IAddAgentMenuProps) {
    const { value: agents, load } = useLazyPageProp<TAgentData[]>('agents');
    const [isAdding, setIsAdding] = useState(false);
    const present = new Set(
        conversation.participants.map((member) => member.agent_public_id),
    );
    const addable = agents?.filter(
        (agent) => agent.is_usable && !present.has(agent.public_id),
    );

    const add = (agent: TAgentData): void => {
        router.post(
            storeAgent.url(conversation.public_id),
            { agent_public_id: agent.public_id },
            {
                only: CONVERSATION_CHANGE_PROPS,
                preserveScroll: true,
                onStart: () => setIsAdding(true),
                onSuccess: () => toast.success(`${agent.name} was added`),
                onError: () => toast.error(`Could not add ${agent.name}`),
                onFinish: () => setIsAdding(false),
            },
        );
    };

    return (
        <DropdownMenu onOpenChange={(open) => open && load()}>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    disabled={isAdding}
                    className={triggerClassName}
                >
                    {isAdding ? <Spinner /> : <Bot aria-hidden />}
                    Add an agent
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64">
                <DropdownMenuLabel>Agents you can use</DropdownMenuLabel>
                {addable === undefined ? (
                    <DropdownMenuItem disabled>
                        <Spinner />
                        Loading…
                    </DropdownMenuItem>
                ) : addable.length === 0 ? (
                    <DropdownMenuItem disabled>
                        {agents?.some((agent) => agent.is_usable)
                            ? 'All your agents are here'
                            : 'You have no agents yet'}
                    </DropdownMenuItem>
                ) : (
                    addable.map((agent) => (
                        <DropdownMenuItem
                            key={agent.public_id}
                            onSelect={() => add(agent)}
                        >
                            <UserAvatar
                                user={agent}
                                variant="tile"
                                className="size-5 rounded-[5px] text-[10px]"
                            />
                            {agent.name}
                        </DropdownMenuItem>
                    ))
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
