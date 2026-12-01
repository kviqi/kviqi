import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { DialogSearchInput } from '@/components/inbox/dialog-search-input';
import {
    filterPeople,
    PeoplePickerList,
    PersonPickerOption,
} from '@/components/inbox/people-picker-list';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import type { TStackUserData } from '@/lib/conversation-helpers';
import { store as storeDirect } from '@/routes/inbox/direct';

export interface INewDirectMessageDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The other people in the stack; undefined while loading. */
    people: TStackUserData[] | undefined;
    /** The agents you can message, yours and shared ones; undefined while loading. */
    agents: TAgentData[] | undefined;
}

interface IPersonSearchProps {
    people: TStackUserData[] | undefined;
    agents: TAgentData[] | undefined;
    onClose(): void;
}

/** The agents whose name holds the query. */
function filterAgents(agents: TAgentData[], query: string): TAgentData[] {
    const needle = query.trim().toLowerCase();

    if (needle === '') {
        return agents;
    }

    return agents.filter((agent) => agent.name.toLowerCase().includes(needle));
}

/** Mounted while the dialog is open, so it starts with an empty search. */
function PersonSearch({ people, agents, onClose }: IPersonSearchProps) {
    const [query, setQuery] = useState('');
    /** The email or agent public id being opened. */
    const [openingKey, setOpeningKey] = useState<string | null>(null);

    const open = (
        key: string,
        name: string,
        data: { email: string } | { agent_public_id: string },
    ): void => {
        router.post(storeDirect.url(), data, {
            onStart: () => setOpeningKey(key),
            onSuccess: onClose,
            onError: () => toast.error(`Could not message ${name}`),
            onFinish: () => setOpeningKey(null),
        });
    };

    const message = (person: TStackUserData): void =>
        open(person.email, person.name, { email: person.email });

    const messageAgent = (agent: TAgentData): void =>
        open(agent.public_id, agent.name, {
            agent_public_id: agent.public_id,
        });

    const matchingAgents = agents ? filterAgents(agents, query) : [];

    const messageFirstMatch = (): void => {
        if (openingKey !== null) {
            return;
        }

        const firstAgent = matchingAgents[0];

        if (firstAgent) {
            messageAgent(firstAgent);

            return;
        }

        const first = people ? filterPeople(people, query)[0] : undefined;

        if (first) {
            message(first);
        }
    };

    return (
        <div className="grid gap-2">
            <DialogSearchInput
                value={query}
                onChange={setQuery}
                label="Search people and agents"
                onEnter={messageFirstMatch}
            />
            {matchingAgents.length > 0 ? (
                <div className="grid gap-1">
                    <p className="px-2 text-xs font-medium text-muted-foreground">
                        Your agents
                    </p>
                    <ul aria-label="Agents" className="space-y-0.5">
                        {matchingAgents.map((agent) => (
                            <li key={agent.public_id}>
                                <button
                                    type="button"
                                    onClick={() => messageAgent(agent)}
                                    disabled={openingKey !== null}
                                    className="flex min-h-11 w-full items-center gap-2.5 rounded-[7px] px-2 py-1.5 text-left transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:pointer-events-none"
                                >
                                    <UserAvatar
                                        user={agent}
                                        variant="tile"
                                        className="size-7 rounded-[7px] text-xs"
                                    />
                                    <span className="min-w-0 flex-1 truncate text-[14.5px]">
                                        {agent.name}
                                    </span>
                                    {openingKey === agent.public_id ? (
                                        <Spinner />
                                    ) : (
                                        <span className="truncate text-[12.5px] text-muted-foreground">
                                            {AGENT_KIND_LABELS[agent.kind]}
                                        </span>
                                    )}
                                </button>
                            </li>
                        ))}
                    </ul>
                    <p className="px-2 pt-1 text-xs font-medium text-muted-foreground">
                        People
                    </p>
                </div>
            ) : null}
            <PeoplePickerList
                people={people}
                query={query}
                renderPerson={(person) => (
                    <PersonPickerOption
                        person={person}
                        onClick={() => message(person)}
                        disabled={openingKey !== null}
                        trailing={
                            openingKey === person.email ? (
                                <Spinner />
                            ) : (
                                <span className="truncate text-[12.5px] text-muted-foreground">
                                    {person.email}
                                </span>
                            )
                        }
                    />
                )}
            />
        </div>
    );
}

/**
 * Picks someone in the stack, or one of your agents, and opens your direct
 * conversation with them. Replying to an agent there starts it.
 */
export function NewDirectMessageDialog({
    open,
    onOpenChange,
    people,
    agents,
}: INewDirectMessageDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>New message</DialogTitle>
                    <DialogDescription>
                        Message someone in your stack, or one of your agents,
                        directly.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <PersonSearch
                        people={people}
                        agents={agents}
                        onClose={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
