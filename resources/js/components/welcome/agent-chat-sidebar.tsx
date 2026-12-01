import { cn } from '@/lib/utils';

const CHANNELS = ['general', 'checkout', 'alerts'] as const;

const AGENTS = [
    { name: 'Coder', isWorking: true },
    { name: 'Researcher', isWorking: true },
    { name: 'Reporter', isWorking: false },
] as const;

const PEOPLE = ['Ida Lund', 'Jonas Berg'] as const;

/** A small grey heading over a group of rows. */
function GroupLabel({ children }: { children: string }) {
    return (
        <p className="mt-4 mb-1.5 px-2 text-xs font-bold text-sidebar-muted">
            {children}
        </p>
    );
}

/** The dark list of channels, agents and people beside the made-up chat. */
export function AgentChatSidebar() {
    return (
        <div className="bg-sidebar px-2.5 py-4 text-sm text-sidebar-foreground sm:w-56 sm:shrink-0">
            <p className="px-2 text-[15px] font-extrabold text-sidebar-strong">
                Acme web team
            </p>
            <GroupLabel>Channels</GroupLabel>
            {CHANNELS.map((channel) => (
                <p
                    key={channel}
                    className={cn(
                        'rounded-md px-2 py-1',
                        channel === 'checkout' &&
                            'bg-sidebar-primary font-bold text-sidebar-strong',
                    )}
                >
                    # {channel}
                </p>
            ))}
            <GroupLabel>Agents</GroupLabel>
            {AGENTS.map((agent) => (
                <p
                    key={agent.name}
                    className="flex items-center gap-2 px-2 py-1"
                >
                    <span
                        className={cn(
                            'size-2 rounded-full',
                            agent.isWorking
                                ? 'bg-emerald-400'
                                : 'border-[1.5px] border-sidebar-muted',
                        )}
                    />
                    {agent.name}
                </p>
            ))}
            <GroupLabel>People</GroupLabel>
            {PEOPLE.map((person) => (
                <p key={person} className="px-2 py-1">
                    {person}
                </p>
            ))}
        </div>
    );
}
