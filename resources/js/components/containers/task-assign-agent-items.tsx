import { Fragment, useState } from 'react';
import { AgentIcon } from '@/components/agents/agent-icon';
import { AssigneeMenuItem } from '@/components/containers/task-assign-box-parts';
import {
    DropdownMenuCheckboxItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';

type TAssignableAgentData = App.Actions.Agent.Data.AssignableAgentData;
type TTaskAssigneeData = App.Actions.Task.Data.TaskAssigneeData;

export interface ITaskAssignAgentItemsProps {
    /** The agents you can assign, then any assigned ones you no longer can. */
    agents: (TAssignableAgentData | TTaskAssigneeData)[];
    assignedEmails: Set<string>;
    /** Assigns or unassigns an agent; `planFirst` is set when assigning one that can plan first. */
    onToggle(email: string, planFirst?: boolean): void;
}

/** Whether assigning this agent can ask it to plan first. */
function canPlanFirst(
    agent: TAssignableAgentData | TTaskAssigneeData,
): agent is TAssignableAgentData {
    return 'can_plan_first' in agent && agent.can_plan_first;
}

/**
 * The Agents part of the assign menu. Under a coding agent that isn't
 * assigned yet, "Plan first" starts at the agent's own setting and applies
 * to this assignment.
 */
export function TaskAssignAgentItems({
    agents,
    assignedEmails,
    onToggle,
}: ITaskAssignAgentItemsProps) {
    const [planFirstChoices, setPlanFirstChoices] = useState<
        Record<string, boolean>
    >({});

    if (agents.length === 0) {
        return null;
    }

    return (
        <>
            <DropdownMenuSeparator />
            <DropdownMenuLabel>Agents</DropdownMenuLabel>
            {agents.map((agent) => {
                const isAssigned = assignedEmails.has(agent.email);
                const showsPlanFirst = canPlanFirst(agent) && !isAssigned;
                const planFirst = showsPlanFirst
                    ? (planFirstChoices[agent.email] ?? agent.plan_first)
                    : undefined;

                return (
                    <Fragment key={agent.email}>
                        <AssigneeMenuItem
                            name={agent.name}
                            icon={
                                <AgentIcon
                                    name={agent.name}
                                    emoji={agent.avatar_emoji}
                                    className="h-6 w-6"
                                />
                            }
                            isAssigned={isAssigned}
                            onSelect={() => onToggle(agent.email, planFirst)}
                        />
                        {showsPlanFirst ? (
                            <DropdownMenuCheckboxItem
                                checked={planFirst}
                                // Keep the menu open: this only sets how it starts.
                                onSelect={(event) => event.preventDefault()}
                                onCheckedChange={(checked) =>
                                    setPlanFirstChoices((current) => ({
                                        ...current,
                                        [agent.email]: checked === true,
                                    }))
                                }
                                className="ml-8 text-[13px] text-muted-foreground"
                            >
                                Plan first
                            </DropdownMenuCheckboxItem>
                        ) : null}
                    </Fragment>
                );
            })}
        </>
    );
}
