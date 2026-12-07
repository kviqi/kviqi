import { usePage } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import { useState } from 'react';
import { AgentIcon } from '@/components/agents/agent-icon';
import { sortEligibleUsers } from '@/components/containers/task-assign-box-parts';
import { TaskSelectionAssignRow } from '@/components/containers/task-selection-assign-row';
import type { ITaskSelectionAssignee } from '@/components/containers/task-selection-assign-row';
import {
    TaskSelectionBarMenu,
    TaskSelectionMenuFootnote,
} from '@/components/containers/task-selection-bar-menu';
import type { ITaskSelectionMenuPlacement } from '@/components/containers/task-selection-bar-menu';
import type {
    TContainerMemberData,
    TContainerTaskData,
} from '@/components/containers/types';
import { MenuInput } from '@/components/menu-input';
import { DropdownMenuLabel } from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import type { Auth } from '@/types';

export interface ITaskSelectionAssignMenuProps {
    tasks: TContainerTaskData[];
    eligibleUsers: TContainerMemberData[];
    onToggle(person: ITaskSelectionAssignee, assign: boolean): void;
}

function AssignMenuBody({
    tasks,
    eligibleUsers,
    onToggle,
}: ITaskSelectionAssignMenuProps) {
    const { auth, assignable_agents: assignableAgents } = usePage<{
        auth: Auth;
    }>().props;
    const [query, setQuery] = useState('');
    const matches = (name: string): boolean =>
        name.toLocaleLowerCase().includes(query.trim().toLocaleLowerCase());
    const assignedAgents = tasks
        .flatMap((task) => task.assignees)
        .filter((assignee) => assignee.is_agent);
    const agents = [...assignableAgents, ...assignedAgents].filter(
        (agent, index, all) =>
            all.findIndex((other) => other.email === agent.email) === index,
    );
    const people = sortEligibleUsers(eligibleUsers, auth.user?.email ?? '');
    const shownPeople = people.filter((person) => matches(person.name));
    const shownAgents = agents.filter((agent) => matches(agent.name));
    const rowProps = { tasks, onToggle };

    return (
        <>
            <div className="p-1">
                <MenuInput
                    aria-label="Find a person or agent"
                    placeholder="Find a person or agent"
                    value={query}
                    autoFocus
                    onChange={(event) => setQuery(event.target.value)}
                    className="h-8"
                />
            </div>
            <div className="max-h-72 overflow-y-auto">
                {shownPeople.length > 0 ? (
                    <DropdownMenuLabel className="text-xs text-muted-foreground">
                        People
                    </DropdownMenuLabel>
                ) : null}
                {shownPeople.map((person) => (
                    <TaskSelectionAssignRow
                        key={person.email}
                        person={person}
                        icon={
                            <UserAvatar
                                user={person}
                                variant="tile"
                                className="size-6 rounded-md text-[11px]"
                            />
                        }
                        {...rowProps}
                    />
                ))}
                {shownAgents.length > 0 ? (
                    <DropdownMenuLabel className="text-xs text-muted-foreground">
                        Agents
                    </DropdownMenuLabel>
                ) : null}
                {shownAgents.map((agent) => (
                    <TaskSelectionAssignRow
                        key={agent.email}
                        person={agent}
                        icon={
                            <AgentIcon
                                name={agent.name}
                                emoji={agent.avatar_emoji}
                                className="size-6"
                            />
                        }
                        {...rowProps}
                    />
                ))}
                {shownPeople.length === 0 && shownAgents.length === 0 ? (
                    <p className="px-2 py-3 text-sm text-muted-foreground">
                        No one matches “{query.trim()}”.
                    </p>
                ) : null}
            </div>
            <TaskSelectionMenuFootnote>
                A dash means some of them have it. Click it to give it to all{' '}
                {tasks.length}.
            </TaskSelectionMenuFootnote>
        </>
    );
}

/** People, then agents, each checked when every selected task has them. */
export function TaskSelectionAssignMenu({
    variant,
    label = 'Assign',
    ...props
}: ITaskSelectionAssignMenuProps & ITaskSelectionMenuPlacement) {
    return (
        <TaskSelectionBarMenu
            icon={UserRound}
            label={label}
            variant={variant}
            contentClassName="w-72"
        >
            <AssignMenuBody {...props} />
        </TaskSelectionBarMenu>
    );
}
