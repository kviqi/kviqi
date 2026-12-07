import { usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import type { ComponentProps } from 'react';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

/**
 * "Ask an agent", the bar's one primary button, with two of your agents
 * beside the label. It opens the agent chat panel.
 */
export function TaskSelectionAskAgentButton({
    className,
    ...props
}: ComponentProps<'button'>) {
    const { assignable_agents: agents } = usePage().props;
    const shownAgents = agents.slice(0, 2);

    return (
        <button
            type="button"
            className={cn(
                'inline-flex h-9 shrink-0 items-center gap-2 rounded-lg bg-primary pr-3.5 pl-2 text-[13.5px] font-semibold text-primary-foreground transition-colors outline-none hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-sidebar-ring',
                className,
            )}
            {...props}
        >
            {shownAgents.length > 0 ? (
                <span aria-hidden className="flex -space-x-1">
                    {shownAgents.map((agent) => (
                        <UserAvatar
                            key={agent.email}
                            user={agent}
                            variant="tile"
                            className="size-5 rounded-[5px] text-[10px] ring-2 ring-primary"
                        />
                    ))}
                </span>
            ) : (
                <Sparkles aria-hidden className="size-4" />
            )}
            Ask an agent
        </button>
    );
}
